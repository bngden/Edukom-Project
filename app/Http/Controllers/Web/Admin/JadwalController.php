<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Calendar\CalendarEvents;
use App\Domain\Calendar\SchoolCalendar;
use App\Domain\Scheduling\MeetingChanges;
use App\Domain\Scheduling\ScheduleBoard;
use App\Domain\Scheduling\ScheduleCouriers;
use App\Domain\Scheduling\ScheduleChecks;
use App\Domain\Scheduling\Schedules;
use App\Enums\MeetingCancelCategory;
use App\Enums\MeetingStatus;
use App\Enums\Semester;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\AssignScheduleRowFormRequest;
use App\Http\Requests\Web\Admin\CancelMeetingFormRequest;
use App\Http\Requests\Web\Admin\RescheduleMeetingFormRequest;
use App\Http\Requests\Web\Admin\ReturnScheduleFormRequest;
use App\Http\Requests\Web\Admin\StoreScheduleFormRequest;
use App\Models\Meeting;
use App\Models\Schedule;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use App\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Jadwal (AD-07, AD-08): susun jadwal dari kesepakatan Lengkap, tunjuk tentor per baris, periksa sepuluh hal,
 * Selesaikan Penyusunan, lalu pratinjau, Kembalikan ke Draf, atau Terbitkan. Aturan bisnis di App\Domain\Scheduling.
 */
class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $schools = School::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $school = $schools->firstWhere('id', $request->integer('sekolah')) ?? $schools->first();
        $year = $this->academicYear($request);
        $semester = Semester::tryFrom((string) $request->query('semester')) ?? (today()->month >= 7 ? Semester::Odd : Semester::Even);

        $data = [
            'schools' => $schools, 'school' => $school, 'year' => $year, 'semester' => $semester, 'semesters' => Semester::cases(),
            'agreements' => collect(), 'schedule' => null,
        ];

        if ($school === null) {
            return view('admin.jadwal', $data);
        }

        $data['schedule'] = Schedule::query()
            ->where('school_id', $school->id)->where('academic_year', $year)->where('semester', $semester)
            ->with('agreement')->latest('id')->first();

        if ($data['schedule'] === null) {
            // Hanya versi terbaru tiap kesepakatan; versi lama tidak dapat dipakai menyusun jadwal.
            $data['agreements'] = ScheduleAgreement::query()
                ->where('school_id', $school->id)->where('academic_year', $year)->where('semester', $semester)
                ->whereDoesntHave('supersededBy')->withCount('rows')->latest('id')->limit(10)->get();

            return view('admin.jadwal', $data);
        }

        $schedule = $data['schedule']->load(['returner:id,name', 'publisher:id,name', 'completer:id,name']);
        $board = ScheduleBoard::for($schedule);
        $meetings = $board['meetings']->keyBy('id');

        $calendar = $this->calendarFor($request, $school, $schedule, $board['meetings']);

        return view('admin.jadwal', [
            ...$data,
            ...$calendar,
            'board' => $board,
            'preview' => $schedule->isReady() ? ScheduleBoard::preview($schedule, $board) : null,
            'assignedTutors' => $schedule->isPublished()
                ? $board['meetings']->flatMap(fn ($m) => $m->tutors->where('is_valid_assignment', true)->pluck('tutor_id'))->unique()->count()
                : 0,
            'failedMeetings' => collect($board['summary']['failed'])->map(fn (array $messages, int $id) => ['meeting' => $meetings[$id], 'messages' => $messages])->values(),
            'tutors' => ScheduleBoard::tutors($data['schedule']),
            'courierApplies' => ScheduleCouriers::applies($schedule),
            'courierDays' => ScheduleCouriers::days($schedule),
            'courierOverrides' => ScheduleCouriers::overrides($schedule),
            'couriers' => ScheduleCouriers::couriers(),
            'meetingNeeds' => ScheduleBoard::meetingNeeds($board['meetings']),
            'titles' => ScheduleChecks::TITLES,
        ]);
    }

    /**
     * Kalender bulanan Jadwal: Pertemuan aktif bersama libur nasional, cuti bersama, dan tanggal tidak efektif sekolah.
     * Bulan bawaan: bulan ini bila ada Pertemuan, bila tidak bulan Pertemuan terdekat.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Meeting>  $meetings
     * @return array{calMonth: CarbonImmutable, calEvents: array<string, list<array<string, mixed>>>, calLinks: array<string, string>}
     */
    private function calendarFor(Request $request, School $school, Schedule $schedule, $meetings): array
    {
        $active = $meetings->where('status', '!=', MeetingStatus::Cancelled)->sortBy('date');
        $value = (string) $request->query('bulan');

        if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            $month = CarbonImmutable::createFromFormat('Y-m-d', $value.'-01')->startOfDay();
        } else {
            $today = CarbonImmutable::today();
            $near = $active->first(fn ($m) => $m->date->gte($today->startOfMonth())) ?? $active->last();
            $month = ($near !== null && ! $active->contains(fn ($m) => $m->date->isSameMonth($today)) ? $near->date : $today)->startOfMonth();
        }

        $from = $month->startOfMonth();
        $to = $month->endOfMonth();
        $active->load(['group:id,name', 'program:id,code']);
        $inMonth = $active->filter(fn ($m) => $m->date->betweenIncluded($from, $to));
        $between = SchoolCalendar::between($school, $from, $to);

        $events = CalendarEvents::merge(
            CalendarEvents::holidays($from, $to),
            CalendarEvents::nonEffective($between['non_effective'], $from, $to),
            CalendarEvents::meetings($inMonth->map(fn ($m) => [
                'date' => $m->date->toDateString(),
                'time' => substr((string) $m->starts_at, 0, 5),
                'label' => trim(($m->group?->label() ?? '').' '.($m->program?->code ?? '')),
            ])),
        );

        $base = ['sekolah' => $school->id, 'tahun' => $schedule->academic_year, 'semester' => $schedule->semester->value];

        return [
            'calMonth' => $month,
            'calEvents' => $events,
            'calLinks' => [
                'prev' => route('admin.jadwal', [...$base, 'bulan' => $month->subMonth()->format('Y-m')]),
                'next' => route('admin.jadwal', [...$base, 'bulan' => $month->addMonth()->format('Y-m')]),
                'today' => route('admin.jadwal', [...$base, 'bulan' => today()->format('Y-m')]),
            ],
        ];
    }

    public function store(StoreScheduleFormRequest $request, School $school): RedirectResponse
    {
        $agreement = ScheduleAgreement::query()->where('school_id', $school->id)->findOrFail($request->validated('schedule_agreement_id'));
        $schedule = Schedules::create($agreement);

        return $this->back($schedule)->with('status', 'Jadwal Draf dibuat. Tunjuk tentor untuk setiap baris kesepakatan.');
    }

    public function assignRow(AssignScheduleRowFormRequest $request, School $school, Schedule $schedule): RedirectResponse
    {
        abort_unless($schedule->school_id === $school->id, 404);
        $row = ScheduleAgreementRow::query()->findOrFail($request->validated('row_id'));

        $saved = Schedules::assignRow($schedule, $row, $request->payload());

        return $this->back($schedule)->with('status', 'Tentor ditunjuk; '.$saved->meetings()->count().' Pertemuan dibentuk.');
    }

    public function clearRow(School $school, Schedule $schedule, ScheduleAgreementRow $row): RedirectResponse
    {
        abort_unless($schedule->school_id === $school->id, 404);

        Schedules::clearRow($schedule, $row);

        return $this->back($schedule)->with('status', 'Penunjukan tentor dikosongkan dan Pertemuannya dihapus.');
    }

    public function complete(School $school, Schedule $schedule): RedirectResponse
    {
        abort_unless($schedule->school_id === $school->id, 404);

        try {
            Schedules::complete($schedule);
        } catch (ApiException $e) {
            return $this->back($schedule)->withErrors(['general' => $e->getMessage()], 'complete');
        }

        return $this->back($schedule)->with('status', 'Penyusunan selesai. Seluruh Pertemuan berstatus Siap Terbit.');
    }

    public function returnToDraft(ReturnScheduleFormRequest $request, School $school, Schedule $schedule): RedirectResponse
    {
        abort_unless($schedule->school_id === $school->id, 404);

        try {
            Schedules::returnToDraft($schedule, $request->validated('note'));
        } catch (ApiException $e) {
            return $this->back($schedule)->withErrors(['general' => $e->getMessage()], 'publish');
        }

        return $this->back($schedule)->with('status', 'Jadwal dikembalikan ke Draf. Perbaiki lalu selesaikan penyusunan lagi.');
    }

    public function publish(Request $request, School $school, Schedule $schedule): RedirectResponse
    {
        abort_unless($schedule->school_id === $school->id, 404);

        try {
            $schedule = Schedules::publish($schedule, $request->boolean('confirm_laptop_check'));
        } catch (ApiException $e) {
            $redirect = $this->back($schedule)->withErrors(['general' => $e->getMessage()], 'publish');

            return $e->errorCode === 'PUBLISH_FAILED' ? $redirect->withFragment('tidak-lolos') : $redirect->withFragment('pratinjau');
        }

        return $this->back($schedule)->with('status', 'Jadwal terbit. Tentor yang ditugaskan menerima pemberitahuan.');
    }

    public function rescheduleMeeting(RescheduleMeetingFormRequest $request, School $school, Schedule $schedule, Meeting $meeting): RedirectResponse
    {
        abort_unless($schedule->school_id === $school->id && $meeting->schedule_id === $schedule->id, 404);

        try {
            MeetingChanges::reschedule($meeting, $request->validated('date'), $request->validated('starts_at'), $request->validated('reason'));
        } catch (ApiException $e) {
            return $this->back($schedule)->withInput()->withErrors(['general' => $e->getMessage(), 'meeting_id' => $meeting->id], 'reschedule')->withFragment('pertemuan-terbit');
        }

        return $this->back($schedule)->with('status', 'Pertemuan dijadwalkan ulang. Tentor yang ditugaskan menerima pemberitahuan.')->withFragment('pertemuan-terbit');
    }

    public function cancelMeeting(CancelMeetingFormRequest $request, School $school, Schedule $schedule, Meeting $meeting): RedirectResponse
    {
        abort_unless($schedule->school_id === $school->id && $meeting->schedule_id === $schedule->id, 404);

        try {
            MeetingChanges::cancel(
                $meeting,
                MeetingCancelCategory::from($request->validated('category')),
                $request->validated('reason'),
                $request->validated('coordination_result'),
            );
        } catch (ApiException $e) {
            return $this->back($schedule)->withInput()->withErrors(['general' => $e->getMessage(), 'meeting_id' => $meeting->id], 'cancel')->withFragment('pertemuan-terbit');
        }

        return $this->back($schedule)->with('status', 'Pertemuan dibatalkan. Tentor yang ditugaskan menerima pemberitahuan.')->withFragment('pertemuan-terbit');
    }

    private function academicYear(Request $request): string
    {
        $year = (string) $request->query('tahun');

        if (preg_match('/^\d{4}\/\d{4}$/', $year) === 1) {
            return $year;
        }

        $start = today()->month >= 7 ? today()->year : today()->year - 1;

        return $start.'/'.($start + 1);
    }

    public function saveCourierDay(Request $request, School $school, Schedule $schedule, int $weekday): RedirectResponse
    {
        abort_unless($schedule->school_id === $school->id && $weekday >= 1 && $weekday <= 7, 404);
        $data = $request->validate(['courier_id' => ['nullable', 'integer'], 'delivery_time' => ['nullable', 'string'], 'pickup_time' => ['nullable', 'string'], 'note' => ['nullable', 'string', 'max:255']]);

        try {
            $warnings = ScheduleCouriers::saveDay($schedule, $weekday, $data['courier_id'] ?? null, $data['delivery_time'] ?? null, $data['pickup_time'] ?? null, $data['note'] ?? null);
        } catch (ApiException $e) {
            return $this->back($schedule)->withErrors(collect($e->errors)->flatten()->all() ?: [$e->getMessage()], 'courier');
        }

        return $this->back($schedule)->with('status', trim('Kurir disimpan. '.implode(' ', $warnings)));
    }

    public function saveMeetingCourier(Request $request, School $school, Schedule $schedule, Meeting $meeting): RedirectResponse
    {
        abort_unless($schedule->school_id === $school->id && $meeting->schedule_id === $schedule->id, 404);
        $data = $request->validate(['courier_id' => ['nullable', 'integer'], 'delivery_time' => ['nullable', 'string'], 'pickup_time' => ['nullable', 'string'], 'note' => ['nullable', 'string', 'max:255']]);

        try {
            $warnings = ScheduleCouriers::saveMeeting($meeting, $data['courier_id'] ?? null, $data['delivery_time'] ?? null, $data['pickup_time'] ?? null, $data['note'] ?? null);
        } catch (ApiException $e) {
            return $this->back($schedule)->withErrors(collect($e->errors)->flatten()->all() ?: [$e->getMessage()], 'courier')->withFragment('pertemuan-terbit');
        }

        return $this->back($schedule)->with('status', trim('Kurir disimpan. '.implode(' ', $warnings)))->withFragment('pertemuan-terbit');
    }

    private function back(Schedule $schedule): RedirectResponse
    {
        return to_route('admin.jadwal', ['sekolah' => $schedule->school_id, 'tahun' => $schedule->academic_year, 'semester' => $schedule->semester->value]);
    }
}
