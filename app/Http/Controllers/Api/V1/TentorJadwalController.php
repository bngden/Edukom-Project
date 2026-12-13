<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reporting\ReportExports;
use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TentorMeetingIndexRequest;
use App\Http\Requests\Api\V1\TentorScheduleExportRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @group Tentor — Jadwal
 *
 * Pertemuan Terbit milik tentor yang sedang masuk. Pertemuan tentor lain → 404.
 */
class TentorJadwalController extends Controller
{
    /**
     * Daftar Pertemuan saya
     *
     * Terbit dan Penugasan Sah atas nama tentor; rentang tanggal opsional.
     */
    public function index(TentorMeetingIndexRequest $request): JsonResponse
    {
        $tutor = CurrentTutor::for($request->user());
        $from = $request->validated('from') ? CarbonImmutable::parse($request->validated('from')) : null;
        $to = $request->validated('to') ? CarbonImmutable::parse($request->validated('to')) : null;

        return response()->json(['data' => TutorSchedule::payload($tutor, TutorSchedule::meetings($tutor, $from, $to)), 'meta' => ['periods' => TutorSchedule::periods($tutor)]]);
    }

    /**
     * Detail Pertemuan saya
     */
    public function show(Request $request, string $meeting): JsonResponse
    {
        abort_unless(ctype_digit($meeting), 404);

        return response()->json(['data' => TutorSchedule::detail(CurrentTutor::for($request->user()), (int) $meeting)]);
    }

    /**
     * Unduh jadwal resmi
     *
     * Per sekolah dan semester beserta jumlah minggu efektif; `format=print` (HTML cetak) atau `csv`.
     */
    public function export(TentorScheduleExportRequest $request): Response
    {
        $tutor = CurrentTutor::for($request->user());
        $v = $request->validated();
        $doc = TutorSchedule::officialDocument($tutor, (int) $v['school_id'], $v['academic_year'], $v['semester']);

        return $v['format'] === 'csv'
            ? response(TutorSchedule::csv($doc), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="jadwal-resmi.csv"'])
            : response(ReportExports::printHtml($doc), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
