<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reporting\MeetingReportReviews;
use App\Enums\NotHeldCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DecideDocumentRequest;
use App\Http\Requests\Api\V1\ListDocumentReviewsRequest;
use App\Http\Requests\Api\V1\RecordNotHeldRequest;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;

/**
 * @group Verifikasi Laporan Pertemuan (Admin)
 *
 * Pemeriksaan laporan Pertemuan tentor (AD-14). Hanya Admin; peran lain 403. Tidak mengesahkan presensi atau honorarium.
 */
class MeetingReportReviewController extends Controller
{
    /**
     * Antrean laporan (versi terbaru per tentor per Pertemuan)
     */
    public function index(ListDocumentReviewsRequest $request): JsonResponse
    {
        $page = MeetingReportReviews::queue($request->validated())->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn (MeetingReport $r) => self::resource($r))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * Detail laporan sesuai keadaan saat dikirim
     */
    public function show(MeetingReport $meetingReport): JsonResponse
    {
        $meetingReport->load(['meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'tutor:id,name', 'review.reviewer:id,name']);

        return response()->json(['data' => self::resource($meetingReport) + ['snapshot' => $meetingReport->snapshot, 'differences' => MeetingReportReviews::differences($meetingReport), 'criteria' => MeetingReportReviews::CRITERIA]]);
    }

    /**
     * Tetapkan keputusan (hasil tiap kriteria; catatan wajib bila Perlu Perbaikan)
     */
    public function decide(DecideDocumentRequest $request, MeetingReport $meetingReport): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => self::resource(MeetingReportReviews::decide($meetingReport, $d['results'], $d['note'] ?? null))]);
    }

    /**
     * Laporan yang lewat tenggat tanpa dikirim
     */
    public function overdue(): JsonResponse
    {
        return response()->json(['data' => MeetingReportReviews::overdue()]);
    }

    /**
     * Catat Tidak Terlaksana
     */
    public function notHeld(RecordNotHeldRequest $request): JsonResponse
    {
        $d = $request->validated();
        $row = MeetingReportReviews::markNotHeld(Meeting::query()->findOrFail($d['meeting_id']), Tutor::query()->findOrFail($d['tutor_id']), NotHeldCategory::from($d['category']), $d['reason']);

        return response()->json(['data' => ['id' => $row->id, 'category' => $row->category->value, 'category_label' => $row->category->label(), 'reason' => $row->reason]], 201);
    }

    /**
     * @return array<string, mixed>
     */
    public static function resource(MeetingReport $r): array
    {
        $m = $r->meeting;

        return [
            'id' => $r->id, 'version' => $r->version, 'status' => $r->status->value, 'status_label' => $r->status->label(), 'submitted_at' => $r->submitted_at->toIso8601String(),
            'tutor' => ['id' => $r->tutor_id, 'name' => $r->tutor?->name],
            'meeting' => ['id' => $m->id, 'date' => $m->date->toDateString(), 'school' => $m->school?->name, 'program' => $m->program?->name, 'group' => $m->group?->name],
            'review' => $r->review ? ['decision' => $r->review->decision, 'results' => $r->review->results, 'note' => $r->review->note, 'reviewer' => $r->review->reviewer?->name,
                'reviewed_at' => $r->review->reviewed_at->toIso8601String(), 'report_version' => $r->review->report_version, 'criteria_version' => $r->review->criteria_version] : null,
        ];
    }
}
