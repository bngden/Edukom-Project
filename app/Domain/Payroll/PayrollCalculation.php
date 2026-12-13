<?php

namespace App\Domain\Payroll;

use App\Domain\Administration\AdministrationCompleteness;
use App\Domain\Attendance\Attendances;
use App\Domain\Audit\Audit;
use App\Domain\Honorarium\HonorRates;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Tutor\TutorDistances;
use App\Enums\AttendanceStatus;
use App\Enums\DistanceSource;
use App\Enums\HonorBasis;
use App\Enums\PayrollPeriodStatus;
use App\Enums\RateType;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\HonorComponent;
use App\Models\Meeting;
use App\Models\PayrollAdjustment;
use App\Models\PayrollLine;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\School;
use App\Models\Tutor;
use App\Models\TutorSchoolDistance;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Perhitungan honorarium per periode (AD-24). Hanya sesi Sah pada periode Ditutup; besaran memakai tanggal sesi.
 * Setiap baris menyimpan sesi, sekolah, besaran, dan jarak yang dipakai sehingga angka dapat ditelusuri.
 */
class PayrollCalculation
{
    /**
     * Hitung atau hitung ulang. Penyesuaian Admin dipertahankan. Ditolak bila periode belum Ditutup atau sudah diajukan.
     */
    public static function calculate(PayrollPeriod $period): PayrollRun
    {
        return DB::transaction(function () use ($period) {
            $period = PayrollPeriod::query()->lockForUpdate()->findOrFail($period->id);
            if (! in_array($period->status, [PayrollPeriodStatus::Closed, PayrollPeriodStatus::Rejected], true)) {
                throw ApiException::conflict('Honorarium hanya dapat dihitung pada periode yang sudah ditutup.', [], 'PERIOD_NOT_CLOSED');
            }
            $run = PayrollRun::query()->where('payroll_period_id', $period->id)->lockForUpdate()->first();
            if ($run?->submitted_at !== null) {
                throw ApiException::conflict('Honorarium sudah diajukan kepada Owner dan tidak dapat dihitung ulang.', [], 'PAYROLL_SUBMITTED');
            }

            $run = $run ?? new PayrollRun(['payroll_period_id' => $period->id, 'calculation_count' => 0]);
            $period->forceFill(['status' => PayrollPeriodStatus::Closed])->save();
            $run->forceFill(['calculation_count' => $run->calculation_count + 1, 'calculated_at' => now(), 'calculated_by' => auth()->id()])->save();
            PayrollLine::query()->where('payroll_run_id', $run->id)->delete();

            $rows = self::buildLines($period);
            foreach (array_chunk($rows, 200) as $chunk) {
                PayrollLine::query()->insert(array_map(fn ($r) => $r + ['payroll_run_id' => $run->id, 'created_at' => now(), 'updated_at' => now()], $chunk));
            }
            Audit::record($run->calculation_count > 1 ? 'payroll.recalculated' : 'payroll.calculated', $run, null, ['Periode' => $period->starts_on->format('m/Y'), 'Baris' => count($rows)]);

            return $run;
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function buildLines(PayrollPeriod $period): array
    {
        $sessions = Attendance::query()->with(['meeting.schedule', 'meeting.school'])->where('status', AttendanceStatus::Valid)
            ->whereHas('meeting', fn ($q) => $q->whereBetween('date', [$period->starts_on->toDateString(), $period->ends_on->toDateString()]))->get()
            ->each(fn (Attendance $a) => $a->setAttribute('is_substitute', in_array('substitute', Attendances::flags($a), true)))
            ->sortBy(fn (Attendance $a) => $a->meeting->date->toDateString().'|'.$a->meeting_id)->values();
        $components = HonorComponent::query()->orderBy('sort_order')->get();
        $distances = TutorSchoolDistance::query()->get()->keyBy(fn ($d) => $d->tutor_id.'-'.$d->school_id);
        $lines = [];

        foreach ($sessions->groupBy('tutor_id') as $tutorId => $own) {
            foreach ($components as $c) {
                $units = match ($c->basis) {
                    HonorBasis::PerValidSession => $own,
                    HonorBasis::PerSchoolVisit => $own->unique(fn ($a) => $a->meeting->school_id.'|'.$a->meeting->date->toDateString()),
                    HonorBasis::PerSchoolPerPeriod => $own->reject(fn ($a) => $a->is_substitute)->unique(fn ($a) => $a->meeting->school_id),
                    HonorBasis::FixedPerPeriod => $own->take(1),
                };
                foreach ($units as $a) {
                    $m = $a->meeting;
                    if (! $c->isActiveOn($m->date)) {
                        continue;
                    }
                    if ($c->code === 'completeness_bonus' && ! self::isComplete((int) $tutorId, $m)) {
                        continue;
                    }
                    $base = ['tutor_id' => (int) $tutorId, 'honor_component_id' => $c->id, 'component_code' => $c->code, 'component_name' => $c->name, 'basis' => $c->basis->value,
                        'school_id' => $m->school_id, 'meeting_id' => $m->id, 'work_date' => $m->date->toDateString(), 'quantity' => 1, 'is_substitute' => $a->is_substitute,
                        'distance_km' => null, 'missing_distance' => false, 'note' => null];
                    if ($c->rate_type === RateType::DistanceTiers) {
                        $d = $distances->get($tutorId.'-'.$m->school_id);
                        if ($d === null) {
                            $lines[] = ['missing_distance' => true, 'note' => 'Jarak belum tersedia'] + $base + ['unit_amount' => 0, 'amount' => 0];

                            continue;
                        }
                        $unit = HonorRates::transportAmountFor($d->km, $m->date);
                        if ($unit === null) {
                            continue;
                        }
                        $lines[] = ['distance_km' => (string) $d->km, 'note' => $a->is_substitute ? 'Jarak domisili tentor pengganti' : null] + $base + ['unit_amount' => $unit, 'amount' => $unit];

                        continue;
                    }
                    $unit = HonorRates::flatAmountFor($c, $m->date);
                    if ($unit === null) {
                        continue;
                    }
                    $lines[] = $base + ['unit_amount' => $unit, 'amount' => $unit];
                }
            }
        }

        return $lines;
    }

    private static function isComplete(int $tutorId, Meeting $m): bool
    {
        $s = $m->schedule;

        return AdministrationCompleteness::status(Tutor::query()->findOrFail($tutorId), $m->school, $s->academic_year, $s->semester)['status'] === 'complete';
    }

    /**
     * Admin mengisi jarak yang belum tersedia, dengan alasan wajib (AC-AD-24.4), lalu perhitungan diulang.
     */
    public static function fillDistance(PayrollPeriod $period, Tutor $tutor, School $school, float $km, string $reason): PayrollRun
    {
        if (trim($reason) === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan pengisian jarak.']]);
        }
        TutorDistances::set($tutor, $school, $km, DistanceSource::Manual, $reason);

        return self::calculate($period);
    }

    /**
     * Penyesuaian bertanda dengan alasan wajib; total tentor tidak boleh negatif (AC-AD-24.5).
     */
    public static function adjust(PayrollPeriod $period, Tutor $tutor, int $amount, string $reason): PayrollAdjustment
    {
        $errors = array_filter(['amount' => $amount === 0 ? ['Nominal tidak boleh nol.'] : null, 'reason' => trim($reason) === '' ? ['Alasan wajib diisi.'] : null]);
        if ($errors !== []) {
            throw ApiException::validation('Penyesuaian tidak valid.', $errors);
        }

        return DB::transaction(function () use ($period, $tutor, $amount, $reason) {
            $period = PayrollPeriod::query()->lockForUpdate()->findOrFail($period->id);
            $run = PayrollRun::query()->where('payroll_period_id', $period->id)->first();
            if ($run === null) {
                throw ApiException::conflict('Honorarium periode ini belum dihitung.', [], 'PAYROLL_NOT_CALCULATED');
            }
            if ($run->submitted_at !== null || ! in_array($period->status, [PayrollPeriodStatus::Closed, PayrollPeriodStatus::Rejected], true)) {
                throw ApiException::conflict('Honorarium sudah diajukan kepada Owner.', [], 'PAYROLL_SUBMITTED');
            }
            $current = self::tutorTotal($period, $run, $tutor->id);
            if ($current + $amount < 0) {
                throw ApiException::validation('Total honorarium tidak boleh negatif.', ['amount' => ['Total honorarium '.$tutor->name.' akan menjadi negatif (saat ini Rp'.number_format($current, 0, ',', '.').').']]);
            }
            $adj = PayrollAdjustment::query()->create(['payroll_period_id' => $period->id, 'tutor_id' => $tutor->id, 'amount' => $amount, 'reason' => trim($reason), 'created_by' => auth()->id()]);
            Audit::record('payroll.adjusted', $tutor, null, ['Periode' => $period->starts_on->format('m/Y'), 'Nominal' => $amount], trim($reason));

            return $adj;
        });
    }

    public static function tutorTotal(PayrollPeriod $period, PayrollRun $run, int $tutorId): int
    {
        return (int) PayrollLine::query()->where('payroll_run_id', $run->id)->where('tutor_id', $tutorId)->sum('amount')
            + (int) PayrollAdjustment::query()->where('payroll_period_id', $period->id)->where('tutor_id', $tutorId)->sum('amount');
    }

    /**
     * Ringkasan per tentor dengan komponen, penyesuaian, total, dan peringatan (AC-AD-24.4, 24.6).
     *
     * @return array{run: ?PayrollRun, rows: Collection<int, array<string, mixed>>, missing_distance: int, can_finalize: bool}
     */
    public static function summary(PayrollPeriod $period): array
    {
        $run = PayrollRun::query()->where('payroll_period_id', $period->id)->first();
        if ($run === null) {
            return ['run' => null, 'rows' => collect(), 'missing_distance' => 0, 'can_finalize' => false];
        }
        $lines = PayrollLine::query()->where('payroll_run_id', $run->id)->get()->groupBy('tutor_id');
        $adjust = PayrollAdjustment::query()->where('payroll_period_id', $period->id)->get()->groupBy('tutor_id');
        $prev = self::previousTotals($period);
        $threshold = (int) (app(PolicyParameters::class)->getOrNull('unusual_honorarium_threshold_percent') ?? 30);
        $tutors = Tutor::query()->whereIn('id', $lines->keys()->merge($adjust->keys())->unique())->orderBy('name')->get(['id', 'name'])->keyBy('id');

        $rows = $tutors->map(function (Tutor $t) use ($lines, $adjust, $prev, $threshold) {
            $l = $lines->get($t->id, collect());
            $components = $l->groupBy('component_code')->map(fn ($g) => ['name' => $g->first()->component_name, 'quantity' => $g->count(), 'amount' => (int) $g->sum('amount')])->all();
            $adj = (int) $adjust->get($t->id, collect())->sum('amount');
            $total = (int) $l->sum('amount') + $adj;
            $warnings = [];
            if ($total === 0) {
                $warnings[] = 'Honorarium bernilai nol';
            }
            $before = $prev[$t->id] ?? null;
            if ($before !== null && $before > 0 && abs($total - $before) * 100 > $threshold * $before) {
                $warnings[] = 'Berbeda '.round(abs($total - $before) * 100 / $before).'% dari periode sebelumnya (Rp'.number_format($before, 0, ',', '.').')';
            }

            return ['tutor_id' => $t->id, 'tutor' => $t->name, 'components' => $components, 'adjustments' => $adj, 'total' => $total, 'previous_total' => $before,
                'missing_distance' => $l->where('missing_distance', true)->count(), 'warnings' => $warnings];
        })->values();

        $missing = $rows->sum('missing_distance');

        return ['run' => $run, 'rows' => $rows, 'missing_distance' => (int) $missing, 'can_finalize' => $missing === 0];
    }

    /** @return array<int, int> total periode sebelumnya per tentor */
    private static function previousTotals(PayrollPeriod $period): array
    {
        $prevPeriod = PayrollPeriod::query()->where('starts_on', $period->starts_on->subMonthNoOverflow()->startOfMonth()->toDateString())->first();
        $run = $prevPeriod ? PayrollRun::query()->where('payroll_period_id', $prevPeriod->id)->first() : null;
        if ($run === null) {
            return [];
        }
        $out = PayrollLine::query()->where('payroll_run_id', $run->id)->selectRaw('tutor_id, SUM(amount) as t')->groupBy('tutor_id')->pluck('t', 'tutor_id')->map(fn ($v) => (int) $v)->all();
        foreach (PayrollAdjustment::query()->where('payroll_period_id', $prevPeriod->id)->selectRaw('tutor_id, SUM(amount) as t')->groupBy('tutor_id')->pluck('t', 'tutor_id') as $id => $v) {
            $out[$id] = ($out[$id] ?? 0) + (int) $v;
        }

        return $out;
    }

    /**
     * Rincian satu tentor sampai ke sesi, sekolah, besaran, dan jarak (AC-AD-24.7).
     *
     * @return array<string, mixed>
     */
    public static function detail(PayrollPeriod $period, Tutor $tutor): array
    {
        $run = PayrollRun::query()->where('payroll_period_id', $period->id)->first();
        $lines = $run === null ? collect() : PayrollLine::query()->with('school:id,name')->where('payroll_run_id', $run->id)->where('tutor_id', $tutor->id)->orderBy('component_code')->orderBy('work_date')->orderBy('id')->get();

        return ['tutor' => ['id' => $tutor->id, 'name' => $tutor->name], 'lines' => $lines->map(fn (PayrollLine $l) => ['component' => $l->component_name, 'basis' => HonorBasis::from($l->basis)->label(), 'date' => $l->work_date->toDateString(),
            'school' => $l->school?->name, 'meeting_id' => $l->meeting_id, 'quantity' => $l->quantity, 'unit_amount' => $l->unit_amount, 'amount' => $l->amount,
            'distance_km' => $l->distance_km === null ? null : (string) $l->distance_km, 'is_substitute' => $l->is_substitute, 'missing_distance' => $l->missing_distance, 'note' => $l->note])->values(),
            'adjustments' => PayrollAdjustment::query()->where('payroll_period_id', $period->id)->where('tutor_id', $tutor->id)->orderBy('id')->get(['id', 'amount', 'reason', 'created_at'])
                ->map(fn ($a) => ['id' => $a->id, 'amount' => (int) $a->amount, 'reason' => $a->reason, 'created_at' => $a->created_at->toIso8601String()])->values(),
            'total' => $run === null ? 0 : self::tutorTotal($period, $run, $tutor->id)];
    }
}
