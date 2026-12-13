<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reporting\ReportExports;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReportFilterRequest;
use App\Models\ReportExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pencarian dan ekspor laporan rinci Admin (AD-35): peserta, jadwal, realisasi, kelengkapan dokumen.
 */
class ReportController extends Controller
{
    /**
     * Cari laporan
     *
     * `type`: participants, schedule, realization, documents. Penyaring: from, to, school_id, class_id, group_id,
     * tutor_id, status, academic_year. Hasil kosong ditandai `empty: true`. Memuat 50 baris pertama dan `total`.
     */
    public function show(ReportFilterRequest $request): JsonResponse
    {
        return response()->json(['data' => ReportExports::preview($request->reportType(), $request->filters())]);
    }

    /**
     * Ekspor langsung
     *
     * `format=csv|print`. Memuat judul, penyaring, nama pengekspor, dan waktu ekspor. Melebihi batas → 409
     * `EXPORT_TOO_LARGE`; persempit penyaring atau siapkan berkas.
     */
    public function export(ReportFilterRequest $request): StreamedResponse|Response
    {
        return self::respond(ReportExports::export($request->reportType(), $request->filters(), $request->user()), $request->validated('format') ?? 'csv');
    }

    /**
     * Siapkan berkas ekspor
     *
     * Berkas dibuat di latar belakang; pengguna diberi notifikasi saat siap. 202.
     */
    public function prepare(ReportFilterRequest $request): JsonResponse
    {
        $export = ReportExports::prepare($request->reportType(), $request->validated('format') ?? 'csv', $request->filters(), $request->user());

        return response()->json(['data' => self::resource($export->refresh())], 202);
    }

    /** Berkas ekspor saya */
    public function mine(Request $request): JsonResponse
    {
        return response()->json(['data' => ReportExport::query()->where('user_id', $request->user()->id)->latest('id')->limit(50)->get()->map(fn ($e) => self::resource($e))]);
    }

    /** Unduh berkas ekspor (hanya pemilik; 409 `EXPORT_NOT_READY` bila belum siap). */
    public function download(Request $request, ReportExport $reportExport): Response
    {
        $file = ReportExports::file($reportExport, $request->user());

        return response($file['content'], 200, ['Content-Type' => $file['format'] === 'print' ? 'text/html; charset=UTF-8' : 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.$file['name'].'"']);
    }

    /** @return StreamedResponse|Response */
    public static function respond(array $doc, string $format)
    {
        if ($format === 'print') {
            return response(ReportExports::printHtml($doc), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return LeaveRecapController::csv(ReportExports::csvLines($doc), str($doc['title'])->slug()->toString());
    }

    /** @return array<string, mixed> */
    public static function resource(ReportExport $e): array
    {
        return ['id' => $e->id, 'type' => $e->type, 'title' => ReportExports::title($e->type), 'format' => $e->format, 'filters' => $e->filters, 'status' => $e->status,
            'row_count' => $e->row_count, 'ready_at' => $e->ready_at?->toIso8601String(), 'error' => $e->error];
    }
}
