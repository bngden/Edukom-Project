<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reporting\MeetingReportReopening;
use App\Domain\Reporting\MeetingReportReviews;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListOwnerReportsRequest;
use App\Http\Requests\Api\V1\ProcurementReasonRequest;
use App\Models\MeetingReport;
use Illuminate\Http\JsonResponse;

/**
 * @group Laporan Pertemuan (Owner)
 *
 * Hanya Owner; peran lain 403. Pembukaan kembali laporan terverifikasi (OW-06).
 */
class OwnerMeetingReportController extends Controller
{
    /**
     * Daftar laporan
     *
     * Versi terbaru per tentor per Pertemuan. Filter `status` (verified bawaan, needs_revision, submitted, all), `school_id`, `tutor_id`. 25 per halaman.
     */
    public function index(ListOwnerReportsRequest $request): JsonResponse
    {
        $page = MeetingReportReopening::query($request->validated())->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn (MeetingReport $r) => MeetingReportReviewController::resource($r) + self::reopenInfo($r))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * Detail laporan
     *
     * Isi saat dikirim (`snapshot`) dan seluruh versi (`versions`).
     */
    public function show(MeetingReport $meetingReport): JsonResponse
    {
        $meetingReport->load(['meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'tutor:id,name', 'review.reviewer:id,name']);

        return response()->json(['data' => MeetingReportReviewController::resource($meetingReport) + self::reopenInfo($meetingReport) + [
            'snapshot' => $meetingReport->snapshot,
            'criteria' => MeetingReportReviews::CRITERIA,
            'versions' => MeetingReportReopening::versions($meetingReport)->map(fn (MeetingReport $v) => ['id' => $v->id, 'version' => $v->version, 'status' => $v->status->value, 'status_label' => $v->status->label(), 'submitted_at' => $v->submitted_at->toIso8601String()] + self::reopenInfo($v) + [
                'note' => $v->review?->note, 'reviewer' => $v->review?->reviewer?->name,
            ])->values(),
        ]]);
    }

    /**
     * Buka kembali laporan
     *
     * `reason` wajib. Hanya laporan Terverifikasi versi terbaru; menghasilkan versi baru Perlu Perbaikan dan versi lama tetap tersimpan. Bukan Terverifikasi → 409 `REPORT_NOT_VERIFIED`; bukan versi terbaru → 409 `NOT_LATEST_VERSION`. Tentor dan Admin diberi tahu.
     */
    public function reopen(ProcurementReasonRequest $request, MeetingReport $meetingReport): JsonResponse
    {
        $new = MeetingReportReopening::reopen($meetingReport, $request->validated('reason'));
        $new->load(['meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'tutor:id,name']);

        return response()->json(['data' => MeetingReportReviewController::resource($new) + self::reopenInfo($new)]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function reopenInfo(MeetingReport $r): array
    {
        return ['reopened_from_id' => $r->reopened_from_id, 'reopened_at' => $r->reopened_at?->toIso8601String(), 'reopen_reason' => $r->reopen_reason];
    }
}
