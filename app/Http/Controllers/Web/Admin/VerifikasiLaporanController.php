<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Reporting\MeetingReportReviews;
use App\Enums\NotHeldCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListDocumentReviewsRequest;
use App\Http\Requests\Api\V1\RecordNotHeldRequest;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Verifikasi laporan Pertemuan (AD-14).
 */
class VerifikasiLaporanController extends Controller
{
    public function index(ListDocumentReviewsRequest $request): View
    {
        $filters = $request->validated();
        $items = MeetingReportReviews::queue($filters)->paginate(15)->withQueryString();
        $items->getCollection()->each(fn (MeetingReport $r) => $r->setAttribute('differences', MeetingReportReviews::differences($r))->setAttribute('content', MeetingReportReviews::content($r)));

        return view('admin.verifikasi-laporan', [
            'items' => $items, 'criteria' => MeetingReportReviews::CRITERIA, 'overdue' => MeetingReportReviews::overdue(),
            'filters' => $filters + ['school_id' => null, 'status' => null], 'schools' => School::query()->orderBy('name')->get(['id', 'name']),
            'categories' => NotHeldCategory::cases(),
        ]);
    }

    public function decide(Request $request, MeetingReport $meetingReport): RedirectResponse
    {
        $data = $request->validate(['met' => ['required', 'array'], 'met.*' => ['in:0,1'], 'note' => ['nullable', 'string', 'max:2000']], [], ['met' => 'hasil kriteria', 'note' => 'catatan']);
        $results = collect(MeetingReportReviews::CRITERIA)->map(fn ($c, $i) => ['criterion' => $c, 'met' => ($data['met'][$i] ?? '0') === '1'])->all();
        $r = MeetingReportReviews::decide($meetingReport, $results, $data['note'] ?? null);

        return back()->with('status', 'Keputusan disimpan: '.$r->status->label().'.');
    }

    public function notHeld(RecordNotHeldRequest $request): RedirectResponse
    {
        $d = $request->validated();
        MeetingReportReviews::markNotHeld(Meeting::query()->findOrFail($d['meeting_id']), Tutor::query()->findOrFail($d['tutor_id']), NotHeldCategory::from($d['category']), $d['reason']);

        return back()->with('status', 'Dicatat sebagai Tidak Terlaksana.');
    }
}
