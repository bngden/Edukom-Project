<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Replacement\NoSubstitute;
use App\Domain\Replacement\Replacements;
use App\Domain\Replacement\SubstituteRequests;
use App\Enums\ReplacementKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListReplacementCasesRequest;
use App\Http\Requests\Api\V1\ReplacementActionRequest;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequest;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;

/**
 * @group Pengesahan Pengganti (Admin)
 *
 * Peninjauan izin dan pengesahan tentor pengganti (AD-16). Hanya Admin; peran lain 403.
 */
class ReplacementCaseController extends Controller
{
    /**
     * Antrean kasus
     *
     * Default menampilkan kasus yang masih berjalan; izin mendesak dan Pertemuan terdekat di atas.
     */
    public function index(ListReplacementCasesRequest $request): JsonResponse
    {
        $page = Replacements::queue($request->validated())->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn (ReplacementCase $c) => self::resource($c))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * Calon pengganti
     *
     * Hanya tentor Aktif, diperingkat: layak, sudah bersedia, lalu jarak terdekat.
     */
    public function candidates(ReplacementCase $replacementCase): JsonResponse
    {
        return response()->json(['data' => Replacements::candidates($replacementCase)->values()]);
    }

    /**
     * Sahkan pengganti
     *
     * Sementara berdiri sendiri per kasus; Tetap harus mencakup seluruh Pertemuan tentor asal pada program dan kelompok yang sama.
     * Kasus yang gagal tetap menunggu dan alasannya dikembalikan.
     */
    public function approve(ReplacementActionRequest $request): JsonResponse
    {
        $d = $request->validated();
        $result = Replacements::approveMany($d['case_ids'], ReplacementKind::from($d['replacement_kind']), $d['correction_reason'] ?? null);

        return response()->json(['data' => $result]);
    }

    /**
     * Tolak izin
     */
    public function rejectLeave(ReplacementActionRequest $request, ReplacementCase $replacementCase): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => self::resource(Replacements::rejectLeave($replacementCase, $d['rejection_reason_id'], $d['note'] ?? null, $d['correction_reason'] ?? null)->refresh())]);
    }

    /**
     * Tolak calon pengganti
     */
    public function rejectCandidate(ReplacementActionRequest $request, ReplacementCase $replacementCase): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => self::resource(Replacements::rejectCandidate($replacementCase, $d['rejection_reason_id'], $d['note'] ?? null, $d['correction_reason'] ?? null)->refresh())]);
    }

    /**
     * Tetapkan pengganti langsung
     *
     * Hanya Sementara; kesediaan dicatat lewat `willingness_note`.
     */
    public function assignDirect(ReplacementActionRequest $request, ReplacementCase $replacementCase): JsonResponse
    {
        $d = $request->validated();
        $case = Replacements::assignDirect($replacementCase, Tutor::query()->findOrFail($d['candidate_tutor_id']), ReplacementKind::Temporary, $d['willingness_note'], $d['correction_reason'] ?? null);

        return response()->json(['data' => self::resource($case->refresh())]);
    }

    /**
     * Teruskan kepada Owner lebih awal
     *
     * Wajib menyertakan `note` hasil koordinasi.
     */
    public function escalate(ReplacementActionRequest $request, ReplacementCase $replacementCase): JsonResponse
    {
        return response()->json(['data' => self::resource(NoSubstitute::escalate($replacementCase, $request->validated('note'))->refresh())]);
    }

    /**
     * Catat keputusan Owner pada jadwal
     *
     * Hanya setelah Owner memutuskan. Penjadwalan ulang memakai `date` dan `starts_at`; pembatalan memakai `reason` dan `coordination_result`.
     */
    public function applyDecision(ReplacementActionRequest $request, ReplacementCase $replacementCase): JsonResponse
    {
        return response()->json(['data' => self::resource(NoSubstitute::applyDecision($replacementCase, $request->validated())->refresh())]);
    }

    /**
     * Batalkan izin yang sudah disetujui
     */
    public function cancel(ReplacementActionRequest $request, ReplacementCase $replacementCase): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => self::resource(Replacements::cancelApproved($replacementCase, $d['reason'], $d['correction_reason'] ?? null)->refresh())]);
    }

    /**
     * Calon untuk beberapa kasus
     *
     * Calon aktif yang bebas bentrok pada semua Pertemuan terpilih, jarak terdekat dahulu.
     */
    public function candidatesFor(ReplacementActionRequest $request): JsonResponse
    {
        $cases = ReplacementCase::query()->with('meeting')->whereIn('id', $request->validated('case_ids'))->get();
        abort_if($cases->isEmpty(), 404);

        return response()->json(['data' => SubstituteRequests::candidatesFor($cases)->values()]);
    }

    /**
     * Kirim permintaan kesediaan
     *
     * Satu permintaan ke satu calon untuk beberapa kasus dari tentor asal yang sama.
     */
    public function sendRequest(ReplacementActionRequest $request): JsonResponse
    {
        $d = $request->validated();
        $req = SubstituteRequests::send(Tutor::query()->with('user')->findOrFail($d['candidate_tutor_id']), $d['case_ids']);

        return response()->json(['data' => self::requestResource($req)], 201);
    }

    /**
     * Batalkan permintaan kesediaan
     */
    public function cancelRequest(SubstituteRequest $substituteRequest): JsonResponse
    {
        return response()->json(['data' => self::requestResource(SubstituteRequests::cancel($substituteRequest))]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function requestResource(SubstituteRequest $r): array
    {
        $r->loadMissing(['candidate:id,name', 'items']);

        return ['id' => $r->id, 'status' => $r->status, 'candidate' => $r->candidate->name, 'expires_at' => $r->expires_at->toIso8601String(),
            'items' => $r->items->map(fn ($i) => ['case_id' => $i->replacement_case_id, 'status' => $i->status->value])->values()];
    }

    /**
     * @return array<string, mixed>
     */
    public static function resource(ReplacementCase $c): array
    {
        $c->loadMissing(['meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'originalTutor:id,name', 'candidate:id,name', 'rejectionReason:id,name', 'leaveRequest']);
        $m = $c->meeting;

        return [
            'id' => $c->id, 'cause' => $c->cause->value, 'cause_label' => $c->cause->label(), 'status' => $c->status->value, 'status_label' => $c->status->label(),
            'is_urgent' => $c->is_urgent, 'is_direct' => $c->is_direct, 'is_correction' => $c->is_correction, 'correction_reason' => $c->correction_reason,
            'replacement_kind' => $c->replacement_kind?->value, 'willingness_note' => $c->willingness_note, 'decision_note' => $c->decision_note,
            'rejection_reason' => $c->rejectionReason?->name, 'escalation_deadline' => NoSubstitute::escalationDeadline($c)?->toIso8601String(),
            'escalated_at' => $c->escalated_at?->toIso8601String(), 'escalation_note' => $c->escalation_note, 'owner_decision' => $c->owner_decision, 'owner_decision_note' => $c->owner_decision_note, 'outcome_note' => $c->outcome_note, 'overdue' => Replacements::isOverdue($c),
            'decision_deadline' => Replacements::decisionDeadline($m)->toIso8601String(),
            'leave' => $c->leaveRequest ? ['id' => $c->leaveRequest->id, 'kind' => $c->leaveRequest->kind->value, 'reason' => $c->leaveRequest->reason, 'status' => $c->leaveRequest->status->value] : null,
            'original_tutor' => ['id' => $c->originalTutor->id, 'name' => $c->originalTutor->name],
            'candidate' => $c->candidate ? ['id' => $c->candidate->id, 'name' => $c->candidate->name] : null,
            'meeting' => ['id' => $m->id, 'date' => $m->date->toDateString(), 'starts_at' => substr((string) $m->starts_at, 0, 5), 'ends_at' => substr((string) $m->ends_at, 0, 5),
                'school' => $m->school->name, 'program' => $m->program->name, 'group' => $m->group->name],
            'eligibility' => $c->status->value === 'waiting_admin' ? Replacements::eligibility($c) : [],
        ];
    }
}
