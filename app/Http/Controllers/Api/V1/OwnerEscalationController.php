<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Replacement\OwnerLeaveDecisions;
use App\Enums\ReplacementKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\OwnerEscalationDecisionRequest;
use App\Http\Requests\Api\V1\OwnerLeaveApproveRequest;
use App\Http\Requests\Api\V1\OwnerLeaveRejectRequest;
use App\Models\ReplacementCase;
use Illuminate\Http\JsonResponse;

/**
 * @group Izin Mendesak dan Eskalasi (Owner)
 *
 * Hanya Owner; peran lain 403. Izin mendesak di luar jam layanan Admin (OW-04) dan kasus tanpa pengganti (OW-05).
 */
class OwnerEscalationController extends Controller
{
    /**
     * Izin mendesak
     *
     * Hanya terisi di luar jam layanan Admin (`meta.admin_in_service` = false). Memuat Pertemuan, tentor asal, alasan, lampiran, dan calon yang sudah menerima.
     */
    public function urgent(): JsonResponse
    {
        $page = OwnerLeaveDecisions::urgentQueue()->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn (ReplacementCase $c) => ReplacementCaseController::resource($c) + ['has_attachment' => $c->leaveRequest?->attachment_path !== null])->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'admin_in_service' => OwnerLeaveDecisions::inAdminService()],
        ]);
    }

    /**
     * Sahkan pengganti
     *
     * Pemeriksaan kelayakan sama dengan Admin. Dalam jam layanan Admin → 409 `ADMIN_IN_SERVICE`; belum layak → 409 `CASE_NOT_APPROVABLE` beserta alasannya.
     */
    public function approve(OwnerLeaveApproveRequest $request, ReplacementCase $replacementCase): JsonResponse
    {
        $case = OwnerLeaveDecisions::approve($replacementCase, ReplacementKind::from($request->validated('replacement_kind') ?? 'temporary'));

        return response()->json(['data' => ReplacementCaseController::resource($case)]);
    }

    /**
     * Tolak izin
     *
     * `rejection_reason_id` dari daftar baku yang aktif. Pertemuan kembali kepada tentor asal.
     */
    public function reject(OwnerLeaveRejectRequest $request, ReplacementCase $replacementCase): JsonResponse
    {
        $d = $request->validated();
        $case = OwnerLeaveDecisions::reject($replacementCase, (int) $d['rejection_reason_id'], $d['note'] ?? null);

        return response()->json(['data' => ReplacementCaseController::resource($case)]);
    }

    /**
     * Kasus tanpa pengganti
     *
     * Kasus Dieskalasi dengan sekolah, kelompok, jadwal, tentor asal, penyebab, riwayat permintaan, catatan koordinasi Admin, dan calon layak.
     */
    public function escalated(): JsonResponse
    {
        $page = OwnerLeaveDecisions::escalatedQueue()->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn (ReplacementCase $c) => ReplacementCaseController::resource($c) + [
                'history' => OwnerLeaveDecisions::history($c)->values(),
                'eligible_candidates' => OwnerLeaveDecisions::eligibleCandidates($c)->map(fn ($t) => ['id' => $t['id'], 'name' => $t['name']])->values(),
            ])->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * Putuskan kasus tanpa pengganti
     *
     * `decision`: `assign` (wajib `candidate_tutor_id`, berlaku langsung), `reschedule`, atau `cancel` (diteruskan kepada Admin untuk dicatat pada jadwal). `note` wajib.
     */
    public function decide(OwnerEscalationDecisionRequest $request, ReplacementCase $replacementCase): JsonResponse
    {
        $d = $request->validated();
        $case = OwnerLeaveDecisions::decide($replacementCase, $d['decision'], $d['note'], isset($d['candidate_tutor_id']) ? (int) $d['candidate_tutor_id'] : null);

        return response()->json(['data' => ReplacementCaseController::resource($case)]);
    }
}
