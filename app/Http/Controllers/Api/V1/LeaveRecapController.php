<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Replacement\LeaveRecap;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LeaveRecapRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Admin — Rekap Izin
 */
class LeaveRecapController extends Controller
{
    /**
     * Rekap izin dan penggantian
     *
     * Per tentor: jumlah izin, sesi digantikan, sesi menggantikan, dan penanda ambang frekuensi izin.
     */
    public function index(LeaveRecapRequest $request): JsonResponse
    {
        return response()->json(['data' => LeaveRecap::rows($request->validated()), 'meta' => ['threshold' => LeaveRecap::threshold()]]);
    }

    /**
     * Ekspor rekap (CSV)
     */
    public function export(LeaveRecapRequest $request): StreamedResponse
    {
        return self::csv(LeaveRecap::export($request->validated(), (string) $request->user()->name));
    }

    /**
     * @param  list<list<string|int>>  $lines
     */
    public static function csv(array $lines, string $name = 'rekap-izin'): StreamedResponse
    {
        return response()->streamDownload(function () use ($lines) {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            foreach ($lines as $l) {
                fputcsv($h, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $l), ';');
            }
            fclose($h);
        }, $name.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
