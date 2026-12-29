<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Calendar\CalendarEvents;
use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\LessonPlans;
use App\Domain\Tutor\TutorSchedule;
use App\Http\Controllers\Api\V1\TentorJadwalController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TentorLessonPlanRequest;
use App\Http\Requests\Api\V1\TentorMeetingIndexRequest;
use App\Http\Requests\Api\V1\TentorScheduleExportRequest;
use App\Models\NonEffectiveDate;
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

        // Kalender bulanan (hanya baca): Pertemuan tentor ini, libur nasional, cuti bersama, dan tanggal tidak efektif sekolahnya.
        $value = (string) $request->query('bulan');
        $month = preg_match('/^\d{4}-\d{2}$/', $value) === 1 ? CarbonImmutable::createFromFormat('Y-m-d', $value.'-01')->startOfDay() : $from->startOfMonth();
        $monthMeetings = collect(TutorSchedule::payload($tutor, TutorSchedule::meetings($tutor, $month->startOfMonth(), $month->endOfMonth())));
        $nonEffective = NonEffectiveDate::query()
            ->whereIn('school_id', $monthMeetings->pluck('school.id')->unique()->all())
            ->where('starts_on', '<=', $month->endOfMonth()->toDateString())->where('ends_on', '>=', $month->startOfMonth()->toDateString())
            ->with('school:id,name')->get()->each(fn ($ne) => $ne->description = $ne->school->name.': '.$ne->description);
        $calEvents = CalendarEvents::merge(
            CalendarEvents::holidays($month->startOfMonth(), $month->endOfMonth()),
            CalendarEvents::nonEffective($nonEffective, $month->startOfMonth(), $month->endOfMonth()),
            CalendarEvents::meetings($monthMeetings->map(fn ($m) => [
                'date' => $m['date'], 'time' => str_replace(':', '.', $m['starts_at']),
                'label' => $m['school']['name'].' · '.$m['group'], 'href' => route('tentor.jadwal.show', $m['id']),
            ])),
        );
        $keep = ['from' => $from->toDateString(), 'to' => $to->toDateString()];

        return view('tentor.jadwal', [
            'meetings' => collect($meetings)->groupBy('date'), 'from' => $from, 'to' => $to, 'periods' => TutorSchedule::periods($tutor),
            'calMonth' => $month, 'calEvents' => $calEvents,
            'calLinks' => [
                'prev' => route('tentor.jadwal', [...$keep, 'bulan' => $month->subMonth()->format('Y-m')]),
                'next' => route('tentor.jadwal', [...$keep, 'bulan' => $month->addMonth()->format('Y-m')]),
                'today' => route('tentor.jadwal', [...$keep, 'bulan' => today()->format('Y-m')]),
            ],
        ]);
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
