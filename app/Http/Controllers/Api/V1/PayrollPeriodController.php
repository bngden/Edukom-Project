<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\PeriodRecap;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PeriodActionRequest;
use App\Http\Requests\Api\V1\PeriodRecapRequest;
use App\Models\PayrollPeriod;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Admin — Periode dan Rekap Presensi
 */
class PayrollPeriodController extends Controller
{
    /**
     * Rekap presensi periode
     *
     * `month` (YYYY-MM, bawaan bulan ini); penyaring `tutor_id`, `school_id`, `status`. Memuat status periode dan penghalang penutupan.
     */
    public function recap(PeriodRecapRequest $request): JsonResponse
    {
        $d = $request->validated();
        $p = self::period($d['month'] ?? now()->format('Y-m'));

        return response()->json(['data' => PeriodRecap::rows($p, $d), 'meta' => ['period' => self::resource($p), 'blockers' => PeriodRecap::blockers($p)]]);
    }

    /**
     * Ekspor rekap periode (CSV)
     */
    public function export(PeriodRecapRequest $request): StreamedResponse
    {
        $d = $request->validated();

        return LeaveRecapController::csv(PeriodRecap::export(self::period($d['month'] ?? now()->format('Y-m')), $d, (string) $request->user()->name), 'rekap-presensi');
    }

    /**
     * Tutup periode
     *
     * Ditolak (409 `PERIOD_HAS_PENDING`) bila masih ada sesi, izin, atau koreksi yang belum diputuskan. Sesi tanpa presensi pulang menjadi Tidak Sah.
     */
    public function close(PeriodActionRequest $request): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => self::resource(PeriodRecap::close(self::period($d['month']), $d['note'] ?? null)->refresh())]);
    }

    /**
     * Buka kembali periode
     *
     * `reason` wajib; ditolak (409 `PERIOD_APPROVED`) bila Owner sudah menyetujui honorarium.
     */
    public function reopen(PeriodActionRequest $request): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => self::resource(PeriodRecap::reopen(self::period($d['month']), (string) ($d['reason'] ?? ''))->refresh())]);
    }

    public static function period(string $month): PayrollPeriod
    {
        [$y, $m] = array_map('intval', explode('-', $month));

        return PeriodRecap::forMonth($y, $m);
    }

    /**
     * @return array<string, mixed>
     */
    public static function resource(PayrollPeriod $p): array
    {
        return ['id' => $p->id, 'month' => $p->starts_on->format('Y-m'), 'starts_on' => $p->starts_on->toDateString(), 'ends_on' => $p->ends_on->toDateString(), 'status' => $p->status->value, 'status_label' => $p->status->label(),
            'closed_at' => $p->closed_at?->toIso8601String(), 'auto_invalidated_count' => $p->auto_invalidated_count, 'reopen_reason' => $p->reopen_reason];
    }
}
