<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Replacement\NoSubstitute;
use App\Http\Controllers\Controller;
use App\Models\ReplacementCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Penanganan izin tanpa pengganti (AD-18).
 */
class TanpaPenggantiController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['follow_up', 'escalated'], true) ? $request->query('status') : 'open';

        return view('admin.tanpa-pengganti', ['items' => NoSubstitute::queue($status)->paginate(15)->withQueryString(), 'status' => $status]);
    }

    public function escalate(Request $request, ReplacementCase $replacementCase): RedirectResponse
    {
        $d = $request->validate(['note' => ['required', 'string', 'max:2000']], [], ['note' => 'catatan koordinasi']);
        NoSubstitute::escalate($replacementCase, $d['note']);

        return back()->with('status', 'Kasus diteruskan kepada Owner.');
    }

    public function applyDecision(Request $request, ReplacementCase $replacementCase): RedirectResponse
    {
        $d = $request->validate(['date' => ['nullable', 'date_format:Y-m-d'], 'starts_at' => ['nullable', 'regex:/^\d{1,2}[:.]\d{2}$/'], 'reason' => ['nullable', 'string', 'max:1000'], 'coordination_result' => ['nullable', 'string', 'max:2000']],
            [], ['date' => 'tanggal baru', 'starts_at' => 'jam baru', 'reason' => 'alasan', 'coordination_result' => 'hasil koordinasi']);
        $case = NoSubstitute::applyDecision($replacementCase, $d);

        return back()->with('status', 'Keputusan dicatat pada jadwal: '.$case->status->label().'. Sampaikan kepada sekolah mitra.');
    }
}
