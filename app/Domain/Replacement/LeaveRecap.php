<?php

namespace App\Domain\Replacement;

use App\Domain\Audit\Audit;
use App\Domain\Policy\PolicyParameters;
use App\Enums\ReplacementStatus;
use App\Exceptions\ApiException;
use App\Models\ReplacementCase;
use App\Models\Tutor;
use Illuminate\Support\Collection;

/**
 * Rekap izin dan penggantian per tentor (AD-19). Satu-satunya sumber angka izin dan penggantian; rekap presensi
 * (AD-21) harus memanggil kelas ini.
 */
class LeaveRecap
{
    /**
     * Jumlah izin, sesi digantikan, dan sesi menggantikan per tentor pada periode tanggal Pertemuan (AC-AD-19.1).
     * Satu izin dihitung sekali walau mencakup banyak Pertemuan. Sesi digantikan/menggantikan hanya yang berstatus Disahkan.
     * Tentor melampaui ambang diberi penanda tanpa sanksi (AC-AD-19.2); ambang kosong berarti tidak ada penanda.
     *
     * @param  array{from?: ?string, to?: ?string, tutor_id?: ?int, status?: ?string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public static function rows(array $filters = []): Collection
    {
        $cases = ReplacementCase::query()->select('replacement_cases.*')->join('meetings', 'meetings.id', '=', 'replacement_cases.meeting_id')
            ->when(filled($filters['from'] ?? null), fn ($q) => $q->whereDate('meetings.date', '>=', $filters['from']))
            ->when(filled($filters['to'] ?? null), fn ($q) => $q->whereDate('meetings.date', '<=', $filters['to']))
            ->when(filled($filters['status'] ?? null), fn ($q) => $q->where('replacement_cases.status', $filters['status']))
            ->get(['replacement_cases.id', 'replacement_cases.original_tutor_id', 'replacement_cases.candidate_tutor_id', 'replacement_cases.leave_request_id', 'replacement_cases.status']);

        $threshold = app(PolicyParameters::class)->getOrNull('leave_frequency_threshold');
        $stats = [];
        foreach ($cases as $c) {
            $o = &$stats[$c->original_tutor_id];
            $o ??= ['leaves' => [], 'replaced' => 0, 'replacing' => 0];
            if ($c->leave_request_id !== null) {
                $o['leaves'][$c->leave_request_id] = true;
            }
            if ($c->status === ReplacementStatus::Approved) {
                $o['replaced']++;
                if ($c->candidate_tutor_id !== null) {
                    $x = &$stats[$c->candidate_tutor_id];
                    $x ??= ['leaves' => [], 'replaced' => 0, 'replacing' => 0];
                    $x['replacing']++;
                    unset($x);
                }
            }
            unset($o);
        }

        $tutors = Tutor::query()->whereIn('id', array_keys($stats))->when(filled($filters['tutor_id'] ?? null), fn ($q) => $q->whereKey($filters['tutor_id']))->orderBy('name')->get(['id', 'name'])->keyBy('id');

        return $tutors->map(function (Tutor $t) use ($stats, $threshold) {
            $s = $stats[$t->id];
            $leaves = count($s['leaves']);

            return ['tutor_id' => $t->id, 'tutor' => $t->name, 'leaves' => $leaves, 'replaced_sessions' => $s['replaced'], 'replacing_sessions' => $s['replacing'],
                'over_threshold' => $threshold !== null && $leaves > (int) $threshold];
        })->values();
    }

    public static function threshold(): ?int
    {
        $v = app(PolicyParameters::class)->getOrNull('leave_frequency_threshold');

        return $v === null ? null : (int) $v;
    }

    /**
     * Ekspor lembar kerja (CSV) dengan judul, penyaring, nama pengekspor, dan waktu ekspor; dibatasi parameter
     * export_row_limit; tercatat pada audit (AC-AD-19.3). Mengembalikan baris CSV.
     *
     * @param  array{from?: ?string, to?: ?string, tutor_id?: ?int, status?: ?string}  $filters
     * @return list<list<string|int>>
     */
    public static function export(array $filters, string $exporter): array
    {
        $rows = self::rows($filters);
        $limit = app(PolicyParameters::class)->getOrNull('export_row_limit');
        if ($limit !== null && $rows->count() > (int) $limit) {
            throw ApiException::conflict("Hasil {$rows->count()} baris melebihi batas ekspor {$limit} baris. Persempit penyaring.", [], 'EXPORT_TOO_LARGE');
        }
        $tutor = filled($filters['tutor_id'] ?? null) ? (Tutor::query()->find($filters['tutor_id'])?->name ?? '-') : 'Semua';
        $status = filled($filters['status'] ?? null) ? (ReplacementStatus::tryFrom($filters['status'])?->label() ?? $filters['status']) : 'Semua';
        $out = [
            ['Rekap Izin dan Penggantian'],
            ['Periode', ($filters['from'] ?? 'awal').' s.d. '.($filters['to'] ?? 'akhir')],
            ['Tentor', $tutor],
            ['Status kasus', $status],
            ['Diekspor oleh', $exporter],
            ['Waktu ekspor', now()->format('d/m/Y H:i')],
            [],
            ['Tentor', 'Jumlah izin', 'Sesi digantikan', 'Sesi menggantikan', 'Penanda frekuensi izin'],
        ];
        foreach ($rows as $r) {
            $out[] = [$r['tutor'], $r['leaves'], $r['replaced_sessions'], $r['replacing_sessions'], $r['over_threshold'] ? 'Melampaui ambang' : ''];
        }
        Audit::record('leave_recap.exported', ['type' => 'leave_recap', 'label' => 'Rekap izin dan penggantian'], null, ['Baris' => $rows->count(), 'Periode' => ($filters['from'] ?? 'awal').' s.d. '.($filters['to'] ?? 'akhir')]);

        return $out;
    }
}
