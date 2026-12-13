<?php

namespace App\Domain\Payroll;

use App\Domain\Attendance\Attendances;
use App\Domain\Attendance\AttendanceValidation;
use App\Domain\Audit\Audit;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Replacement\LeaveRecap;
use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Enums\MeetingStatus;
use App\Enums\PayrollPeriodStatus;
use App\Enums\ReplacementStatus;
use App\Enums\TutorStatus;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\PayrollPeriod;
use App\Models\ReplacementCase;
use App\Models\Tutor;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rekap presensi per periode dan penutupan periode (AD-23). Angka izin diambil dari LeaveRecap (AD-19).
 */
class PeriodRecap
{
    /** Periode bulan kalender; dibuat (Terbuka) bila belum ada. */
    public static function forMonth(int $year, int $month): PayrollPeriod
    {
        $start = CarbonImmutable::create($year, $month, 1);

        return PayrollPeriod::query()->firstOrCreate(['year' => $year, 'month' => $month], ['starts_on' => $start->toDateString(), 'ends_on' => $start->endOfMonth()->toDateString(), 'status' => PayrollPeriodStatus::Open]);
    }

    /**
     * Rekap per tentor (AC-AD-23.1, 23.6). Tentor nonaktif pada akhir periode hanya tampil bila memiliki sesi sah.
     *
     * @param  array{tutor_id?: ?int, school_id?: ?int, status?: ?string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public static function rows(PayrollPeriod $p, array $filters = []): Collection
    {
        $from = $p->starts_on->toDateString();
        $to = $p->ends_on->toDateString();
        $school = $filters['school_id'] ?? null;

        $assign = DB::table('meeting_tutors')->join('meetings', 'meetings.id', '=', 'meeting_tutors.meeting_id')->where('meeting_tutors.is_valid_assignment', true)
            ->whereBetween('meetings.date', [$from, $to])->whereIn('meetings.status', [MeetingStatus::Published->value, MeetingStatus::Cancelled->value])
            ->when($school, fn ($q) => $q->where('meetings.school_id', $school))
            ->get(['meeting_tutors.tutor_id', 'meetings.status'])->groupBy('tutor_id');
        $att = Attendance::query()->join('meetings', 'meetings.id', '=', 'attendances.meeting_id')->whereBetween('meetings.date', [$from, $to])
            ->when($school, fn ($q) => $q->where('meetings.school_id', $school))->get(['attendances.tutor_id', 'attendances.status'])->groupBy('tutor_id');
        $leave = LeaveRecap::rows(['from' => $from, 'to' => $to])->keyBy('tutor_id');

        $ids = $assign->keys()->merge($att->keys())->merge($leave->keys())->unique()->when(filled($filters['tutor_id'] ?? null), fn ($c) => $c->filter(fn ($i) => (int) $i === (int) $filters['tutor_id']));

        return Tutor::query()->with('statusChanges')->whereIn('id', $ids)->orderBy('name')->get()->map(function (Tutor $t) use ($assign, $att, $leave, $p) {
            $a = $att->get($t->id, collect());
            $count = fn (AttendanceStatus ...$s) => $a->filter(fn ($r) => in_array($r->status, $s, true))->count();
            $l = $leave->get($t->id);

            return ['tutor_id' => $t->id, 'tutor' => $t->name, 'tutor_status' => $t->statusOn($p->ends_on->toImmutable())->value,
                'scheduled' => $assign->get($t->id, collect())->filter(fn ($r) => $r->status === MeetingStatus::Published->value)->count(),
                'cancelled' => $assign->get($t->id, collect())->filter(fn ($r) => $r->status === MeetingStatus::Cancelled->value)->count(),
                'valid' => $count(AttendanceStatus::Valid), 'invalid' => $count(AttendanceStatus::Invalid), 'absent' => $count(AttendanceStatus::Absent),
                'undecided' => $count(AttendanceStatus::Pending, AttendanceStatus::NeedsClarification),
                'leaves' => $l['leaves'] ?? 0, 'replaced_sessions' => $l['replaced_sessions'] ?? 0, 'replacing_sessions' => $l['replacing_sessions'] ?? 0, '_att' => $a];
        })->filter(function (array $r) use ($filters) {
            if ($r['tutor_status'] === TutorStatus::Inactive->value && $r['valid'] === 0) {
                return false;
            }
            $status = $filters['status'] ?? null;

            return blank($status) || $r['_att']->contains(fn ($x) => $x->status->value === $status);
        })->map(function (array $r) {
            unset($r['_att']);

            return $r;
        })->values();
    }

    /**
     * Ekspor CSV rekap periode dengan judul, penyaring, pengekspor, dan waktu; dibatasi `export_row_limit` dan diaudit.
     *
     * @param  array{tutor_id?: ?int, school_id?: ?int, status?: ?string}  $filters
     * @return list<list<string|int>>
     */
    public static function export(PayrollPeriod $p, array $filters, string $exporter): array
    {
        $rows = self::rows($p, $filters);
        $limit = app(PolicyParameters::class)->getOrNull('export_row_limit');
        if ($limit !== null && $rows->count() > (int) $limit) {
            throw ApiException::conflict("Hasil {$rows->count()} baris melebihi batas ekspor {$limit} baris. Persempit penyaring.", [], 'EXPORT_TOO_LARGE');
        }
        $out = [['Rekap Presensi Periode '.$p->starts_on->format('m/Y')], ['Periode', $p->starts_on->format('d/m/Y').' s.d. '.$p->ends_on->format('d/m/Y')], ['Status periode', $p->status->label()],
            ['Penyaring', 'tentor='.($filters['tutor_id'] ?? 'semua').'; sekolah='.($filters['school_id'] ?? 'semua').'; status='.($filters['status'] ?? 'semua')],
            ['Diekspor oleh', $exporter], ['Waktu ekspor', now()->format('d/m/Y H:i')], [],
            ['Tentor', 'Status tentor', 'Terjadwal', 'Sah', 'Tidak sah', 'Tidak hadir', 'Dibatalkan', 'Belum diputuskan', 'Izin', 'Digantikan', 'Menggantikan']];
        foreach ($rows as $r) {
            $out[] = [$r['tutor'], $r['tutor_status'] === 'active' ? 'Aktif' : 'Nonaktif', $r['scheduled'], $r['valid'], $r['invalid'], $r['absent'], $r['cancelled'], $r['undecided'], $r['leaves'], $r['replaced_sessions'], $r['replacing_sessions']];
        }
        Audit::record('period_recap.exported', ['type' => 'period_recap', 'label' => 'Rekap presensi periode'], null, ['Baris' => $rows->count(), 'Periode' => $p->starts_on->format('m/Y')]);

        return $out;
    }

    /**
     * Penghalang penutupan (AC-AD-23.2): sesi perlu klarifikasi/belum diputuskan, izin belum diputuskan, koreksi belum diputuskan.
     * Sesi Menunggu yang hanya kekurangan presensi pulang tidak menghalangi: menjadi Tidak Sah saat penutupan (AC-AD-23.3).
     *
     * @return array{attendances: int, leaves: int, corrections: int}
     */
    public static function blockers(PayrollPeriod $p): array
    {
        $from = $p->starts_on->toDateString();
        $to = $p->ends_on->toDateString();
        $attendances = Attendance::query()->with('meeting')->whereIn('status', [AttendanceStatus::Pending, AttendanceStatus::NeedsClarification])
            ->whereHas('meeting', fn ($q) => $q->whereBetween('date', [$from, $to]))->get()
            ->reject(fn (Attendance $a) => self::missingCheckOutOnly($a))->count();
        $leaves = ReplacementCase::query()->whereIn('status', ReplacementStatus::open())->whereHas('meeting', fn ($q) => $q->whereBetween('date', [$from, $to]))->count();
        $corrections = AttendanceCorrection::query()->whereIn('status', CorrectionStatus::open())->whereHas('meeting', fn ($q) => $q->whereBetween('date', [$from, $to]))->count();

        return ['attendances' => $attendances, 'leaves' => $leaves, 'corrections' => $corrections];
    }

    private static function missingCheckOutOnly(Attendance $a): bool
    {
        return $a->status === AttendanceStatus::Pending && $a->check_in_at !== null && $a->check_out_at === null && $a->corrected_check_out_at === null;
    }

    public static function close(PayrollPeriod $p, ?string $note = null): PayrollPeriod
    {
        return DB::transaction(function () use ($p, $note) {
            $p = PayrollPeriod::query()->lockForUpdate()->findOrFail($p->id);
            if ($p->status !== PayrollPeriodStatus::Open) {
                throw ApiException::conflict('Periode sudah ditutup.', [], 'PERIOD_STATE_CONFLICT');
            }
            if (today()->lt($p->ends_on)) {
                throw ApiException::conflict('Periode belum berakhir (cut-off '.$p->ends_on->format('d/m/Y').').', [], 'PERIOD_NOT_ENDED');
            }
            AttendanceValidation::markAbsent();
            $b = self::blockers($p);
            if (array_sum($b) > 0) {
                throw ApiException::conflict("Periode belum dapat ditutup: {$b['attendances']} sesi belum diputuskan, {$b['leaves']} izin belum diputuskan, {$b['corrections']} koreksi belum diputuskan.", $b, 'PERIOD_HAS_PENDING');
            }
            $n = Attendance::query()->where('status', AttendanceStatus::Pending)->whereHas('meeting', fn ($q) => $q->whereBetween('date', [$p->starts_on->toDateString(), $p->ends_on->toDateString()]))->get()
                ->filter(fn (Attendance $a) => self::missingCheckOutOnly($a))->each(function (Attendance $a) {
                    $a->forceFill(['status' => AttendanceStatus::Invalid, 'status_note' => 'Tidak ada presensi pulang dan tidak ada koreksi diterima saat periode ditutup.', 'decided_via' => 'auto', 'decided_at' => now()])->save();
                    Audit::record('attendance.invalidated_on_close', $a, null, ['Status' => 'Tidak Sah']);
                })->count();
            $p->forceFill(['status' => PayrollPeriodStatus::Closed, 'closed_at' => now(), 'closed_by' => auth()->id(), 'auto_invalidated_count' => $n])->save();
            Audit::record('payroll_period.closed', $p, ['status' => 'Terbuka'], ['status' => 'Ditutup', 'sesi_tidak_sah_otomatis' => $n], $note);

            return $p;
        });
    }

    /** Buka kembali dengan alasan wajib selama Owner belum menyetujui honorarium (AC-AD-23.5). */
    public static function reopen(PayrollPeriod $p, string $reason): PayrollPeriod
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan membuka kembali periode.']]);
        }

        return DB::transaction(function () use ($p, $reason) {
            $p = PayrollPeriod::query()->lockForUpdate()->findOrFail($p->id);
            if ($p->status === PayrollPeriodStatus::Open) {
                throw ApiException::conflict('Periode masih terbuka.', [], 'PERIOD_STATE_CONFLICT');
            }
            if (in_array($p->status, [PayrollPeriodStatus::AwaitingApproval, PayrollPeriodStatus::PartiallyApproved, PayrollPeriodStatus::Approved], true)) {
                throw ApiException::conflict('Periode tidak dapat dibuka kembali karena Owner sudah menyetujui honorarium.', [], 'PERIOD_APPROVED');
            }
            $before = $p->status->label();
            $p->forceFill(['status' => PayrollPeriodStatus::Open, 'reopened_at' => now(), 'reopened_by' => auth()->id(), 'reopen_reason' => $reason])->save();
            Audit::record('payroll_period.reopened', $p, ['status' => $before], ['status' => 'Terbuka'], $reason);

            return $p;
        });
    }

    /** Kunci data presensi periode tertutup (AC-AD-23.4). */
    public static function assertEditable(CarbonImmutable|CarbonInterface $meetingDate): void
    {
        if (PeriodGuard::isLocked($meetingDate)) {
            throw ApiException::locked('Presensi pada periode '.$meetingDate->locale('id')->translatedFormat('F Y').' sudah ditutup dan tidak dapat diubah.', 'LOCKED_PERIOD');
        }
    }
}
