<?php

namespace App\Http\Controllers\Web\Owner;

use App\Domain\Reporting\MeetingReportReopening;
use App\Domain\Reporting\MeetingReportReviews;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListOwnerReportsRequest;
use App\Http\Requests\Api\V1\ProcurementReasonRequest;
use App\Models\MeetingReport;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pemantauan pembelajaran: daftar laporan Pertemuan dan pembukaan kembali (OW-06). OW-10 menambah ringkasan di halaman ini.
 */
class PembelajaranController extends Controller
{
    public function index(ListOwnerReportsRequest $request): View
    {
        $filters = $request->validated() + ['status' => 'verified', 'school_id' => null];

        return view('owner.pembelajaran.index', [
            'items' => MeetingReportReopening::query($filters)->paginate(20)->withQueryString(),
            'filters' => $filters,
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(MeetingReport $meetingReport): View
    {
        $meetingReport->load(['meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'tutor:id,name', 'review.reviewer:id,name']);
        $latest = (int) MeetingReport::query()->where('meeting_id', $meetingReport->meeting_id)->where('tutor_id', $meetingReport->tutor_id)->max('version');

        return view('owner.pembelajaran.show', [
            'r' => $meetingReport,
            'versions' => MeetingReportReopening::versions($meetingReport),
            'isLatest' => $meetingReport->version === $latest,
            'criteria' => MeetingReportReviews::CRITERIA,
        ]);
    }

    public function reopen(ProcurementReasonRequest $request, MeetingReport $meetingReport): RedirectResponse
    {
        $new = MeetingReportReopening::reopen($meetingReport, $request->validated('reason'));

        return to_route('owner.pembelajaran.show', $new)->with('status', 'Laporan dibuka kembali sebagai versi '.$new->version.' (Perlu Perbaikan). Tentor dan Admin diberi tahu.');
    }
}
