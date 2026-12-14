<?php

namespace App\Domain\Payroll;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Policy\PolicyParameters;
use App\Enums\PayrollPeriodStatus;
use App\Exceptions\ApiException;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Notifications\EdukomNotification;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan honorarium kepada Owner (AD-25). Keputusan Owner (OW-07) lewat `decide`; pengingat lewat `sendReminders`.
 */
class PayrollSubmission
{
    public static function submit(PayrollPeriod $period): PayrollRun
    {
        return DB::transaction(function () use ($period) {
            [$period, $run] = self::lock($period);
            if (! in_array($period->status, [PayrollPeriodStatus::Closed, PayrollPeriodStatus::Rejected], true)) {
                throw ApiException::conflict('Honorarium hanya dapat diajukan pada periode yang sudah ditutup.', [], 'PERIOD_STATE_CONFLICT');
            }
            if ($run === null) {
                throw ApiException::conflict('Honorarium periode ini belum dihitung.', [], 'PAYROLL_NOT_CALCULATED');
            }
            if (! PayrollCalculation::summary($period)['can_finalize']) {
                throw ApiException::conflict('Masih ada uang transportasi yang jaraknya belum tersedia.', [], 'PAYROLL_MISSING_DISTANCE');
            }
            $run->forceFill(['submitted_at' => now(), 'submitted_by' => auth()->id(), 'reminded_at' => null, 'withdrawn_at' => null, 'rejection_reason' => null, 'decided_at' => null, 'decided_by' => null])->save();
            $period->forceFill(['status' => PayrollPeriodStatus::AwaitingApproval])->save();
            Audit::record('payroll.submitted', $run, null, ['Periode' => $period->starts_on->format('m/Y')]);
            Notifier::send(Recipients::owners(), new EdukomNotification('payroll.submitted', 'Honorarium menunggu persetujuan',
                'Honorarium periode '.$period->starts_on->format('m/Y').' diajukan dan menunggu keputusan Anda.', 'payroll_run', $run->id, '/owner/honorarium/'.$period->starts_on->format('Y-m')));

            return $run;
        });
    }

    public static function withdraw(PayrollPeriod $period): PayrollRun
    {
        return DB::transaction(function () use ($period) {
            [$period, $run] = self::lock($period);
            if ($period->status !== PayrollPeriodStatus::AwaitingApproval || $run === null) {
                throw ApiException::conflict('Pengajuan sudah diputuskan atau belum diajukan; tidak dapat ditarik.', [], 'PAYROLL_NOT_PENDING');
            }
            $run->forceFill(['submitted_at' => null, 'withdrawn_at' => now()])->save();
            $period->forceFill(['status' => PayrollPeriodStatus::Closed])->save();
            Audit::record('payroll.withdrawn', $run, null, ['Periode' => $period->starts_on->format('m/Y')]);

            return $run;
        });
    }

    /**
     * Keputusan Owner: `approved` menerbitkan slip; `rejected` mengembalikan kepada Admin dengan alasan.
     */
    public static function decide(PayrollPeriod $period, string $decision, ?string $reason = null): PayrollRun
    {
        return DB::transaction(function () use ($period, $decision, $reason) {
            [$period, $run] = self::lock($period);
            if ($period->status !== PayrollPeriodStatus::AwaitingApproval || $run === null) {
                throw ApiException::conflict('Honorarium tidak sedang menunggu keputusan.', [], 'PAYROLL_NOT_PENDING');
            }
            if ($decision === 'rejected') {
                if (blank($reason)) {
                    throw ApiException::validation('Alasan penolakan wajib diisi.', ['reason' => ['Tulis alasan penolakan.']]);
                }
                $run->forceFill(['decided_at' => now(), 'decided_by' => auth()->id(), 'rejection_reason' => trim((string) $reason), 'submitted_at' => null])->save();
                $period->forceFill(['status' => PayrollPeriodStatus::Rejected])->save();
                Audit::record('payroll.rejected', $run, null, ['Periode' => $period->starts_on->format('m/Y')], $reason);
                Notifier::send(Recipients::admins(), new EdukomNotification('payroll.rejected', 'Honorarium ditolak Owner', 'Honorarium periode '.$period->starts_on->format('m/Y').' ditolak: '.trim((string) $reason), 'payroll_run', $run->id));

                return $run;
            }
            $run->forceFill(['decided_at' => now(), 'decided_by' => auth()->id()])->save();
            $period->forceFill(['status' => PayrollPeriodStatus::Approved])->save();
            Audit::record('payroll.approved', $run, null, ['Periode' => $period->starts_on->format('m/Y')]);
            PayrollSlips::issueAll($period);

            return $run;
        });
    }

    /** Pengingat satu kali kepada Owner untuk pengajuan yang melewati `owner_approval_reminder_days` (OW-07.7). */
    public static function sendReminders(): int
    {
        $days = (int) (app(PolicyParameters::class)->getOrNull('owner_approval_reminder_days') ?? 0);
        if ($days < 1) {
            return 0;
        }

        $sent = 0;
        PayrollRun::query()->whereNotNull('submitted_at')->whereNull('decided_at')->whereNull('reminded_at')->with('period')->get()
            ->each(function (PayrollRun $run) use ($days, &$sent) {
                if ($run->period->status !== PayrollPeriodStatus::AwaitingApproval || now()->lt($run->submitted_at->addDays($days))) {
                    return;
                }
                $run->forceFill(['reminded_at' => now()])->save();
                Notifier::send(Recipients::owners(), new EdukomNotification('payroll.reminder', 'Honorarium belum diputuskan',
                    'Honorarium periode '.$run->period->starts_on->format('m/Y')." sudah lebih dari {$days} hari menunggu keputusan.", 'payroll_run', $run->id, '/owner/honorarium/'.$run->period->starts_on->format('Y-m')));
                $sent++;
            });

        return $sent;
    }

    /**
     * @return array{0: PayrollPeriod, 1: ?PayrollRun}
     */
    private static function lock(PayrollPeriod $period): array
    {
        return [PayrollPeriod::query()->lockForUpdate()->findOrFail($period->id), PayrollRun::query()->where('payroll_period_id', $period->id)->lockForUpdate()->first()];
    }
}
