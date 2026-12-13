<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\LessonPlans;
use App\Domain\Tutor\TutorSchedule;
use App\Http\Controllers\Api\V1\TentorJadwalController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TentorLessonPlanRequest;
use App\Http\Requests\Api\V1\TentorMeetingIndexRequest;
use App\Http\Requests\Api\V1\TentorScheduleExportRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(TentorMeetingIndexRequest $request): View
    {
        $tutor = CurrentTutor::for($request->user());
        $from = CarbonImmutable::parse($request->validated('from') ?? today()->toDateString());
        $to = $request->validated('to') ? CarbonImmutable::parse($request->validated('to')) : $from->addDays(30);
        $meetings = TutorSchedule::payload($tutor, TutorSchedule::meetings($tutor, $from, $to));

        return view('tentor.jadwal', ['meetings' => collect($meetings)->groupBy('date'), 'from' => $from, 'to' => $to, 'periods' => TutorSchedule::periods($tutor)]);
    }

    public function download(TentorScheduleExportRequest $request): Response
    {
        return app(TentorJadwalController::class)->export($request);
    }

    public function show(Request $request, int $meeting): View
    {
        $tutor = CurrentTutor::for($request->user());

        return view('tentor.jadwal-detail', ['m' => TutorSchedule::detail($tutor, $meeting), 'plan' => LessonPlans::show(CurrentTutor::meeting($tutor, $meeting), $tutor)]);
    }

    public function saveLessonPlan(TentorLessonPlanRequest $request, int $meeting): RedirectResponse
    {
        $tutor = CurrentTutor::for($request->user());
        LessonPlans::save(CurrentTutor::meeting($tutor, $meeting), $tutor, trim((string) $request->validated('content')));

        return redirect()->route('tentor.jadwal.show', $meeting)->with('status', 'Materi rencana disimpan.');
    }
}
