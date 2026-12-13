<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Replacement\LeaveHistory;
use App\Domain\Replacement\LeaveRequests;
use App\Domain\Replacement\Replacements;
use App\Domain\Replacement\TutorSubstitutes;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\ReplacementStatus;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\ReplacementCase;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IzinController extends Controller
{
    public function index(Request $request): View
    {
        $tutor = CurrentTutor::for($request->user());
        $busy = ReplacementCase::query()->whereIn('status', array_map(fn ($s) => $s->value, ReplacementStatus::open()))->pluck('meeting_id');
        $meetings = CurrentTutor::meetings($tutor)->with('school:id,name')->whereDate('date', '>=', today())->whereNotIn('id', $busy)
            ->orderBy('date')->orderBy('starts_at')->limit(80)->get()
            ->filter(fn ($m) => Replacements::startsAt($m)->gt(now()))->values();

        return view('tentor.izin', [
            'meetings' => $meetings,
            'deadlines' => $meetings->mapWithKeys(fn ($m) => [$m->id => LeaveRequests::plannedDeadline($m)?->toIso8601String()]),
            'leaves' => LeaveRequest::query()->with('cases.meeting.school:id,name')->where('tutor_id', $tutor->id)->orderByDesc('id')->limit(30)->get()->map(fn ($l) => LeaveRequests::resource($l)),
            'serverNow' => now()->toIso8601String(),
        ]);
    }

    public function calon(Request $request, string $leave): View
    {
        $tutor = CurrentTutor::for($request->user());
        $l = LeaveRequest::query()->with('cases.meeting.school:id,name')->where('tutor_id', $tutor->id)->whereKey($leave)->firstOrFail();

        return view('tentor.izin-calon', ['leave' => LeaveRequests::resource($l), 'candidates' => TutorSubstitutes::candidates($l), 'requests' => TutorSubstitutes::requests($l)]);
    }

    public function riwayat(Request $request): View
    {
        return view('tentor.izin-riwayat', ['history' => LeaveHistory::for(CurrentTutor::for($request->user()))]);
    }
}
