<?php

namespace App\Domain\Payroll;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Policy\PolicyParameters;
use App\Enums\ObjectionStatus;
use App\Enums\ObjectionSubject;
use App\Enums\PayrollPeriodStatus;
use App\Exceptions\ApiException;
use App\Models\PayrollAdjustment;
use App\Models\PayrollObjection;
use App\Models\PayrollPeriod;
use App\Models\PayrollSlip;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Sanggahan honorarium (AD-26). Pengajuan oleh Tentor (TN-16) dan keputusan Owner (OW-08) ditunda;
 * `submit`, `provideInfo`, dan `ownerDecide` disediakan agar sisi Admin dapat diuji.
 */
class PayrollObjections
{
    public static function submit(PayrollSlip $slip, ObjectionSubject $subject, string $reason, ?string $evidence = null): PayrollObjection
    {
        $days = (int) (app(PolicyParameters::class)->getOrNull('objection_deadline_days') ?? 14);
        if (! $slip->is_current) {
            throw ApiException::conflict('Sanggahan hanya dapat diajukan pada slip terbaru.', [], 'SLIP_NOT_CURRENT');
        }
        if (now()->gt($slip->issued_at->addDays($days))) {
            throw ApiException::conflict("Batas sanggahan {$days} hari sejak slip terbit sudah lewat.", [], 'OBJECTION_DEADLINE_PASSED');
        }
        if (PayrollObjection::query()->where('payroll_slip_id', $slip->id)->whereIn('status', [...ObjectionStatus::open(), ObjectionStatus::Proposed])->exists()) {
            throw ApiException::conflict('Sudah ada sanggahan yang diproses untuk slip ini.', [], 'OBJECTION_OPEN');
        }

        return DB::transaction(function () use ($slip, $subject, $reason, $evidence) {
            $o = PayrollObjection::query()->create(['payroll_slip_id' => $slip->id, 'payroll_period_id' => $slip->payroll_period_id, 'tutor_id' => $slip->tutor_id, 'subject' => $subject,
                'reason' => trim($reason), 'evidence_note' => $evidence, 'status' => ObjectionStatus::Pending, 'due_at' => self::dueFrom(now()->toImmutable())]);
            Audit::record('payroll_objection.submitted', $o, null, ['Periode' => $slip->period->starts_on->format('m/Y'), 'Hal' => $subject->label()]);
            Notifier::send(Recipients::admins(), new EdukomNotification('payroll.objection_submitted', 'Sanggahan honorarium baru', 'Sanggahan '.$subject->label().' dari '.$slip->tutor->name.' perlu ditanggapi.', 'payroll_objection', $o->id));

            return $o;
        });
    }

    public static function provideInfo(PayrollObjection $o, string $info): PayrollObjection
    {
        if ($o->status !== ObjectionStatus::InfoRequested) {
            throw ApiException::conflict('Sanggahan tidak sedang meminta informasi tambahan.', [], 'OBJECTION_STATE_CONFLICT');
        }
        $o->forceFill(['extra_info' => trim($info), 'status' => ObjectionStatus::Pending, 'due_at' => self::dueFrom(now()->toImmutable())])->save();
        Notifier::send(Recipients::admins(), new EdukomNotification('payroll.objection_info', 'Informasi tambahan sanggahan', 'Tentor melengkapi sanggahan honorarium.', 'payroll_objection', $o->id));

        return $o;
    }

    /**
     * Tentor menarik sanggahan yang belum diputuskan Owner (AC-TN-16.2). Tidak ada penyesuaian yang dibuat.
     */
    public static function withdraw(PayrollObjection $o): PayrollObjection
    {
        return DB::transaction(function () use ($o) {
            $o = PayrollObjection::query()->lockForUpdate()->findOrFail($o->id);
            if (! in_array($o->status, [...ObjectionStatus::open(), ObjectionStatus::Proposed], true)) {
                throw ApiException::conflict('Sanggahan sudah diputuskan; tidak dapat ditarik.', [], 'OBJECTION_STATE_CONFLICT');
            }
            $before = $o->status->label();
            $o->forceFill(['status' => ObjectionStatus::Withdrawn, 'withdrawn_at' => now()])->save();
            Audit::record('payroll_objection.withdrawn', $o, ['status' => $before], ['status' => $o->status->label()]);
            Notifier::send(Recipients::admins(), new EdukomNotification('payroll.objection_withdrawn', 'Sanggahan honorarium ditarik', 'Tentor menarik sanggahan honorarium.', 'payroll_objection', $o->id));

            return $o;
        });
    }

    /** Batas tanggapan = N hari kerja (Senin–Jumat) sejak waktu acuan. */
    public static function dueFrom(CarbonImmutable $from): CarbonImmutable
    {
        $left = (int) (app(PolicyParameters::class)->getOrNull('objection_admin_response_workdays') ?? 3);
        $d = $from;
        while ($left > 0) {
            $d = $d->addDay();
            if (! $d->isWeekend()) {
                $left--;
            }
        }

        return $d;
    }

    public static function isOverdue(PayrollObjection $o): bool
    {
        return in_array($o->status, ObjectionStatus::open(), true) && now()->gt($o->due_at);
    }

    /**
     * @param  array{status?: ?string, tutor_id?: ?int, overdue?: ?bool}  $f
     * @return Builder<PayrollObjection>
     */
    public static function query(array $f = []): Builder
    {
        return PayrollObjection::query()->with(['tutor:id,name', 'period', 'slip'])
            ->when(filled($f['status'] ?? null), fn ($q) => $q->where('status', $f['status']))
            ->when(filled($f['tutor_id'] ?? null), fn ($q) => $q->where('tutor_id', $f['tutor_id']))
            ->when(! empty($f['overdue']), fn ($q) => $q->whereIn('status', ObjectionStatus::open())->where('due_at', '<', now()))
            ->orderByRaw("CASE WHEN status IN ('pending','info_requested') THEN 0 ELSE 1 END")->orderBy('due_at');
    }

    /**
     * Tanggapan Admin: `request_info`, `reject`, atau `accept` (wajib `amount` rupiah bertanda bukan nol = usulan penyesuaian).
     * Catatan wajib. Periode yang sudah disetujui tidak dibuka; usulan dicatat pada periode berjalan yang masih terbuka (AC-AD-26.4).
     */
    public static function respond(PayrollObjection $o, string $decision, string $note, ?int $amount = null): PayrollObjection
    {
        if (! in_array($decision, ['request_info', 'reject', 'accept'], true)) {
            throw ApiException::validation('Keputusan tidak dikenal.', ['decision' => ['Pilih request_info, reject, atau accept.']]);
        }
        $errors = array_filter(['note' => trim($note) === '' ? ['Catatan wajib diisi.'] : null,
            'amount' => $decision === 'accept' && ($amount === null || $amount === 0) ? ['Nominal usulan penyesuaian wajib diisi dan bukan nol.'] : null]);
        if ($errors !== []) {
            throw ApiException::validation('Tanggapan tidak valid.', $errors);
        }

        return DB::transaction(function () use ($o, $decision, $note, $amount) {
            $o = PayrollObjection::query()->lockForUpdate()->findOrFail($o->id);
            if (! in_array($o->status, ObjectionStatus::open(), true)) {
                throw ApiException::conflict('Sanggahan sudah ditanggapi.', [], 'OBJECTION_STATE_CONFLICT');
            }
            $before = $o->status->label();
            $attrs = ['decision_note' => trim($note), 'decided_by' => auth()->id(), 'decided_at' => now()];
            $o->forceFill($attrs + match ($decision) {
                'request_info' => ['status' => ObjectionStatus::InfoRequested],
                'reject' => ['status' => ObjectionStatus::Rejected],
                'accept' => ['status' => ObjectionStatus::Proposed, 'proposed_amount' => $amount, 'target_period_id' => self::runningPeriod()->id],
            })->save();
            Audit::record('payroll_objection.'.$decision, $o, ['status' => $before], ['status' => $o->status->label()], trim($note));
            if ($o->tutor->user) {
                Notifier::send($o->tutor->user, new EdukomNotification('payroll.objection_responded', 'Sanggahan honorarium ditanggapi', 'Sanggahan Anda: '.$o->status->label().'. '.trim($note), 'payroll_objection', $o->id));
            }
            if ($decision === 'accept') {
                Notifier::send(Recipients::owners(), new EdukomNotification('payroll.adjustment_proposed', 'Usulan penyesuaian honorarium', 'Usulan penyesuaian Rp'.number_format((int) $amount, 0, ',', '.').' untuk '.$o->tutor->name.' menunggu keputusan.', 'payroll_objection', $o->id));
            }

            return $o;
        });
    }

    /** Periode berjalan yang belum disetujui; periode yang sudah disetujui tidak pernah dibuka kembali. */
    public static function runningPeriod(): PayrollPeriod
    {
        $d = now()->toImmutable()->startOfMonth();
        for ($i = 0; $i < 24; $i++, $d = $d->addMonthNoOverflow()) {
            $p = PeriodRecap::forMonth($d->year, $d->month);
            if (! in_array($p->status, [PayrollPeriodStatus::AwaitingApproval, PayrollPeriodStatus::PartiallyApproved, PayrollPeriodStatus::Approved], true)) {
                return $p;
            }
        }
        throw ApiException::conflict('Tidak ada periode berjalan yang dapat menerima penyesuaian.', [], 'NO_RUNNING_PERIOD');
    }

    /** Keputusan Owner atas usulan (OW-08, ditunda): setuju → penyesuaian pada periode berjalan. */
    public static function ownerDecide(PayrollObjection $o, bool $approve, ?string $note = null): PayrollObjection
    {
        return DB::transaction(function () use ($o, $approve, $note) {
            $o = PayrollObjection::query()->lockForUpdate()->findOrFail($o->id);
            if ($o->status !== ObjectionStatus::Proposed) {
                throw ApiException::conflict('Usulan tidak sedang menunggu keputusan.', [], 'OBJECTION_STATE_CONFLICT');
            }
            if ($approve) {
                PayrollAdjustment::query()->create(['payroll_period_id' => $o->target_period_id, 'tutor_id' => $o->tutor_id, 'amount' => $o->proposed_amount,
                    'reason' => 'Sanggahan periode '.$o->period->starts_on->format('m/Y').': '.$o->decision_note, 'created_by' => auth()->id()]);
            }
            $o->forceFill(['status' => $approve ? ObjectionStatus::Settled : ObjectionStatus::OwnerRejected, 'owner_note' => $note, 'owner_decided_at' => now()])->save();
            Audit::record('payroll_objection.owner_decided', $o, null, ['Keputusan' => $o->status->label()], $note);
            Notifier::send(Recipients::admins(), new EdukomNotification('payroll.objection_owner_decided', 'Owner memutuskan usulan penyesuaian', 'Usulan penyesuaian '.$o->tutor->name.': '.$o->status->label().'.', 'payroll_objection', $o->id));
            if ($o->tutor->user) {
                Notifier::send($o->tutor->user, new EdukomNotification('payroll.objection_owner_decided', 'Keputusan atas sanggahan Anda', 'Usulan penyesuaian atas sanggahan honorarium periode '.$o->period->starts_on->format('m/Y').': '.$o->status->label().'.', 'payroll_objection', $o->id));
            }

            return $o;
        });
    }
}
