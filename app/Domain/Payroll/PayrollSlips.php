<?php

namespace App\Domain\Payroll;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Exceptions\ApiException;
use App\Models\PayrollAdjustment;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\PayrollSlip;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Slip honorarium (AD-25): satu slip per tentor per periode, versi lama tetap tersimpan saat direvisi.
 */
class PayrollSlips
{
    public static function issueAll(PayrollPeriod $period): int
    {
        $run = PayrollRun::query()->where('payroll_period_id', $period->id)->firstOrFail();
        $ids = collect(PayrollCalculation::summary($period)['rows'])->pluck('tutor_id');
        $has = PayrollSlip::query()->where('payroll_period_id', $period->id)->where('is_current', true)->pluck('tutor_id');
        $ids = $ids->diff($has);
        foreach (Tutor::query()->whereIn('id', $ids)->get() as $tutor) {
            self::issue($period, $tutor, false, null);
        }
        Audit::record('payroll.slips_issued', $run, null, ['Slip' => $ids->count()]);

        return $ids->count();
    }

    public static function issue(PayrollPeriod $period, Tutor $tutor, bool $revision, ?string $reason): PayrollSlip
    {
        $detail = PayrollCalculation::detail($period, $tutor);
        $version = (int) PayrollSlip::query()->where('payroll_period_id', $period->id)->where('tutor_id', $tutor->id)->max('version') + 1;
        PayrollSlip::query()->where('payroll_period_id', $period->id)->where('tutor_id', $tutor->id)->update(['is_current' => false]);
        $slip = PayrollSlip::query()->create(['payroll_period_id' => $period->id, 'tutor_id' => $tutor->id, 'version' => $version, 'is_current' => true, 'is_revision' => $revision,
            'revision_reason' => $reason, 'total' => $detail['total'], 'content' => $detail + ['period' => $period->starts_on->format('Y-m')], 'issued_at' => now()]);
        if ($tutor->user) {
            Notifier::send($tutor->user, new EdukomNotification($revision ? 'payroll.slip_revised' : 'payroll.slip_issued', $revision ? 'Slip honorarium direvisi' : 'Slip honorarium terbit',
                'Slip honorarium periode '.$period->starts_on->format('m/Y').($revision ? ' telah direvisi.' : ' sudah tersedia.'), 'payroll_slip', $slip->id));
        }

        return $slip;
    }

    /**
     * Revisi slip: penyesuaian baru (opsional) dan versi slip baru; versi sebelumnya tetap tersimpan. Dipakai penanganan sanggahan (AD-26).
     */
    public static function revise(PayrollPeriod $period, Tutor $tutor, int $adjustment, string $reason): PayrollSlip
    {
        if (trim($reason) === '') {
            throw ApiException::validation('Alasan revisi wajib diisi.', ['reason' => ['Tulis alasan revisi.']]);
        }

        return DB::transaction(function () use ($period, $tutor, $adjustment, $reason) {
            if (! PayrollSlip::query()->where('payroll_period_id', $period->id)->where('tutor_id', $tutor->id)->exists()) {
                throw ApiException::conflict('Slip belum terbit.', [], 'SLIP_NOT_ISSUED');
            }
            $run = PayrollRun::query()->where('payroll_period_id', $period->id)->firstOrFail();
            if ($adjustment !== 0) {
                if (PayrollCalculation::tutorTotal($period, $run, $tutor->id) + $adjustment < 0) {
                    throw ApiException::validation('Total honorarium tidak boleh negatif.', ['amount' => ['Total honorarium akan menjadi negatif.']]);
                }
                PayrollAdjustment::query()->create(['payroll_period_id' => $period->id, 'tutor_id' => $tutor->id, 'amount' => $adjustment, 'reason' => trim($reason), 'created_by' => auth()->id()]);
            }
            $slip = self::issue($period, $tutor, true, trim($reason));
            Audit::record('payroll.slip_revised', $tutor, null, ['Periode' => $period->starts_on->format('m/Y'), 'Versi' => $slip->version], trim($reason));

            return $slip;
        });
    }

    /**
     * @return Collection<int, PayrollSlip>
     */
    public static function current(PayrollPeriod $period): Collection
    {
        return PayrollSlip::query()->with('tutor:id,name')->where('payroll_period_id', $period->id)->where('is_current', true)->orderBy('tutor_id')->get();
    }

    /** @return list<list<string|int>> */
    public static function export(PayrollSlip $slip): array
    {
        $c = $slip->content;
        $out = [['Slip Honorarium'], ['Tentor', $c['tutor']['name']], ['Periode', $c['period']], ['Versi', $slip->version.($slip->is_revision ? ' (revisi)' : '')], [], ['Tanggal', 'Komponen', 'Sekolah', 'Jarak (km)', 'Besaran']];
        foreach ($c['lines'] as $l) {
            $out[] = [$l['date'], $l['component'], (string) $l['school'], (string) $l['distance_km'], $l['amount']];
        }
        foreach ($c['adjustments'] as $a) {
            $out[] = ['', 'Penyesuaian: '.$a['reason'], '', '', $a['amount']];
        }
        $out[] = ['', '', '', 'Total', $slip->total];

        return $out;
    }
}
