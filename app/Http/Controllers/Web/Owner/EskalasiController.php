<?php

namespace App\Http\Controllers\Web\Owner;

use App\Domain\Replacement\OwnerLeaveDecisions;
use App\Enums\ReplacementKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\OwnerEscalationDecisionRequest;
use App\Http\Requests\Api\V1\OwnerLeaveApproveRequest;
use App\Http\Requests\Api\V1\OwnerLeaveRejectRequest;
use App\Models\LeaveRejectionReason;
use App\Models\LeaveRequest;
use App\Models\ReplacementCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Izin mendesak di luar jam layanan Admin (OW-04) dan keputusan atas kasus tanpa pengganti (OW-05).
 */
class EskalasiController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'tanpa-pengganti' ? 'tanpa-pengganti' : 'mendesak';
        $urgent = OwnerLeaveDecisions::urgentQueue()->get();
        $escalated = OwnerLeaveDecisions::escalatedQueue()->get();

        return view('owner.eskalasi.index', [
            'tab' => $tab,
            'inService' => OwnerLeaveDecisions::inAdminService(),
            'urgent' => $urgent,
            'escalated' => $escalated,
            'reasons' => LeaveRejectionReason::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'history' => $escalated->mapWithKeys(fn (ReplacementCase $c) => [$c->id => OwnerLeaveDecisions::history($c)]),
            'candidates' => $escalated->mapWithKeys(fn (ReplacementCase $c) => [$c->id => OwnerLeaveDecisions::eligibleCandidates($c)]),
        ]);
    }

    public function approve(OwnerLeaveApproveRequest $request, ReplacementCase $replacementCase): RedirectResponse
    {
        OwnerLeaveDecisions::approve($replacementCase, ReplacementKind::from($request->validated('replacement_kind') ?? 'temporary'));

        return to_route('owner.eskalasi')->with('status', 'Pengganti disahkan. Tentor asal, pengganti, dan Admin diberi tahu.');
    }

    public function reject(OwnerLeaveRejectRequest $request, ReplacementCase $replacementCase): RedirectResponse
    {
        $d = $request->validated();
        OwnerLeaveDecisions::reject($replacementCase, (int) $d['rejection_reason_id'], $d['note'] ?? null);

        return to_route('owner.eskalasi')->with('status', 'Izin ditolak; Pertemuan kembali kepada tentor asal.');
    }

    public function decide(OwnerEscalationDecisionRequest $request, ReplacementCase $replacementCase): RedirectResponse
    {
        $d = $request->validated();
        OwnerLeaveDecisions::decide($replacementCase, $d['decision'], $d['note'], isset($d['candidate_tutor_id']) ? (int) $d['candidate_tutor_id'] : null);

        return to_route('owner.eskalasi', ['tab' => 'tanpa-pengganti'])->with('status', $d['decision'] === 'assign'
            ? 'Pengganti ditetapkan. Tentor asal, pengganti, dan Admin diberi tahu.'
            : 'Keputusan diteruskan kepada Admin untuk dicatat pada jadwal dan disampaikan kepada sekolah.');
    }

    public function attachment(LeaveRequest $leave): StreamedResponse
    {
        abort_unless($leave->attachment_path !== null && Storage::exists($leave->attachment_path), 404);

        return Storage::download($leave->attachment_path, $leave->attachment_name ?: 'lampiran-izin');
    }
}
