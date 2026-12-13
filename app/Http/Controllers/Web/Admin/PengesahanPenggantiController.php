<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Replacement\Replacements;
use App\Domain\Replacement\SubstituteRequests;
use App\Enums\ReplacementKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListReplacementCasesRequest;
use App\Models\LeaveRejectionReason;
use App\Models\ReplacementCase;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Peninjauan izin dan pengesahan tentor pengganti (AD-16).
 */
class PengesahanPenggantiController extends Controller
{
    public function index(ListReplacementCasesRequest $request): View
    {
        $filters = $request->validated();
        $items = Replacements::queue($filters)->paginate(15)->withQueryString();

        return view('admin.pengesahan-pengganti', [
            'items' => $items,
            'filters' => $filters + ['status' => 'open', 'cause' => null, 'school_id' => null, 'tutor_id' => null],
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
            'reasons' => LeaveRejectionReason::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'tutors' => Tutor::query()->orderBy('name')->get(['id', 'name']),
            'candidates' => $items->getCollection()->mapWithKeys(fn (ReplacementCase $c) => [$c->id => Replacements::candidates($c)]),
            'eligibility' => $items->getCollection()->mapWithKeys(fn (ReplacementCase $c) => [$c->id => $c->status->value === 'waiting_admin' ? Replacements::eligibility($c) : []]),
        ]);
    }

    public function approve(Request $request): RedirectResponse
    {
        $d = $request->validate(['case_ids' => ['required', 'array', 'min:1'], 'case_ids.*' => ['integer'], 'replacement_kind' => ['required', 'in:temporary,permanent'], 'correction_reason' => ['nullable', 'string', 'max:1000']],
            [], ['case_ids' => 'kasus', 'replacement_kind' => 'jenis penggantian', 'correction_reason' => 'alasan koreksi']);
        $r = Replacements::approveMany($d['case_ids'], ReplacementKind::from($d['replacement_kind']), $d['correction_reason'] ?? null);
        $back = back()->with('status', count($r['approved']).' kasus disahkan.');

        return $r['failed'] === [] ? $back : $back->with('failed', $r['failed']);
    }

    public function sendRequest(Request $request): RedirectResponse
    {
        $d = $request->validate(['case_ids' => ['required', 'array', 'min:1'], 'case_ids.*' => ['integer'], 'candidate_tutor_id' => ['required', 'integer', 'exists:tutors,id']], [], ['case_ids' => 'kasus', 'candidate_tutor_id' => 'calon pengganti']);
        SubstituteRequests::send(Tutor::query()->with('user')->findOrFail($d['candidate_tutor_id']), $d['case_ids']);

        return back()->with('status', 'Permintaan kesediaan dikirim.');
    }

    public function rejectLeave(Request $request, ReplacementCase $replacementCase): RedirectResponse
    {
        $d = $request->validate(['rejection_reason_id' => ['required', 'integer'], 'note' => ['nullable', 'string', 'max:1000'], 'correction_reason' => ['nullable', 'string', 'max:1000']], [], ['rejection_reason_id' => 'alasan penolakan']);
        Replacements::rejectLeave($replacementCase, $d['rejection_reason_id'], $d['note'] ?? null, $d['correction_reason'] ?? null);

        return back()->with('status', 'Izin ditolak; Pertemuan kembali kepada tentor asal.');
    }

    public function rejectCandidate(Request $request, ReplacementCase $replacementCase): RedirectResponse
    {
        $d = $request->validate(['rejection_reason_id' => ['required', 'integer'], 'note' => ['nullable', 'string', 'max:1000'], 'correction_reason' => ['nullable', 'string', 'max:1000']], [], ['rejection_reason_id' => 'alasan penolakan']);
        Replacements::rejectCandidate($replacementCase, $d['rejection_reason_id'], $d['note'] ?? null, $d['correction_reason'] ?? null);

        return back()->with('status', 'Calon pengganti ditolak; kasus kembali dicarikan pengganti.');
    }

    public function assignDirect(Request $request, ReplacementCase $replacementCase): RedirectResponse
    {
        $d = $request->validate(['candidate_tutor_id' => ['required', 'integer', 'exists:tutors,id'], 'willingness_note' => ['required', 'string', 'max:1000'], 'correction_reason' => ['nullable', 'string', 'max:1000']],
            [], ['candidate_tutor_id' => 'calon pengganti', 'willingness_note' => 'catatan kesediaan']);
        Replacements::assignDirect($replacementCase, Tutor::query()->findOrFail($d['candidate_tutor_id']), ReplacementKind::Temporary, $d['willingness_note'], $d['correction_reason'] ?? null);

        return back()->with('status', 'Pengganti ditetapkan langsung.');
    }

    public function cancel(Request $request, ReplacementCase $replacementCase): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:1000'], 'correction_reason' => ['nullable', 'string', 'max:1000']], [], ['reason' => 'alasan']);
        Replacements::cancelApproved($replacementCase, $d['reason'], $d['correction_reason'] ?? null);

        return back()->with('status', 'Izin dibatalkan.');
    }
}
