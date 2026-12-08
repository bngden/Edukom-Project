<?php

namespace App\Domain\Scheduling;

use App\Domain\Calendar\ClockTime;
use App\Enums\MeetingStatus;
use App\Enums\ScheduleCheckResult;
use App\Enums\TutorStatus;
use App\Models\Meeting;
use App\Models\Schedule;
use App\Models\ScheduleAgreementRow;
use App\Models\ScheduleRow;
use App\Models\Tutor;
use Illuminate\Support\Collection;

/**
 * Bacaan papan penyusunan jadwal (AC-AD-07.2): baris kesepakatan beserta tentor, Pertemuan, hasil pemeriksaan,
 * kelompok yang belum memiliki Pertemuan, dan panel tentor. Hanya membaca; dipakai API dan halaman /admin/jadwal.
 */
class ScheduleBoard
{
    /**
     * @return array{rows: list<array<string, mixed>>, meetings: Collection<int, Meeting>, results: array<int, array<string, mixed>>, summary: array<string, mixed>, unassigned: list<array<string, mixed>>}
     */
    public static function for(Schedule $schedule): array
    {
        $schedule->loadMissing(['school', 'agreement.rows.program:id,code,name', 'agreement.rows.group:id,name']);
        $rows = ScheduleRow::query()->where('schedule_id', $schedule->id)->with(['tutor:id,name', 'secondTutor:id,name'])->get()
            ->keyBy('schedule_agreement_row_id');
        $meetings = $schedule->meetings()->with('tutors.tutor:id,name')->get();
        $results = ScheduleChecks::forSchedule($schedule);
        $byRow = $meetings->groupBy('schedule_row_id');

        $board = $schedule->agreement->rows->map(function (ScheduleAgreementRow $ar) use ($rows, $byRow, $results) {
            $row = $rows->get($ar->id);
            $rowMeetings = $row === null ? collect() : $byRow->get($row->id, collect());
            $failed = $rowMeetings->filter(fn (Meeting $m) => collect($results[$m->id] ?? [])->contains(fn ($c) => $c['result'] === ScheduleCheckResult::Failed));

            return [
                'agreement_row_id' => $ar->id,
                'weekday' => $ar->weekday->value,
                'weekday_label' => $ar->weekday->label(),
                'starts_at' => ClockTime::format($ar->starts_at),
                'ends_at' => $rowMeetings->first() ? ClockTime::format($rowMeetings->first()->ends_at) : null,
                'program' => ['id' => $ar->program_id, 'code' => $ar->program?->code, 'name' => $ar->program?->name],
                'group' => ['id' => $ar->learning_group_id, 'name' => $ar->group?->name],
                'assigned' => $row !== null,
                'tutors' => $row === null ? [] : array_values(array_filter([
                    $row->tutor ? ['id' => $row->tutor->id, 'name' => $row->tutor->name] : null,
                    $row->secondTutor ? ['id' => $row->secondTutor->id, 'name' => $row->secondTutor->name] : null,
                ])),
                'coordination_notes' => $rowMeetings->first()?->tutors->mapWithKeys(fn ($t) => [$t->tutor_id => $t->coordination_note])->all() ?? [],
                'meeting_count' => $rowMeetings->count(),
                'failed_count' => $failed->count(),
                'skipped_dates' => $row?->skipped_dates ?? [],
            ];
        })->values()->all();

        return [
            'rows' => $board,
            'meetings' => $meetings,
            'results' => $results,
            'summary' => ScheduleChecks::summary($results),
            'unassigned' => collect($board)->where('assigned', false)->values()->all(),
        ];
    }

    /**
     * Tentor berstatus Aktif, ketersediaannya, dan Pertemuan mereka di sekolah lain selama masa kesepakatan
     * (AC-AD-07.2). Ketersediaan selalu Belum Mengisi sampai TN-01 dibangun.
     *
     * @return list<array{id: int, name: string, availability: string, other_schools: list<array{weekday: string, time: string, school: string}>}>
     */
    public static function tutors(Schedule $schedule): array
    {
        $schedule->loadMissing('agreement');
        $tutors = Tutor::query()->with('statusChanges')->orderBy('name')->limit(300)->get(['id', 'name'])
            ->filter(fn (Tutor $t) => $t->statusOn() === TutorStatus::Active)
            ->values();

        $elsewhere = Meeting::query()
            ->whereIn('status', MeetingStatus::occupying())
            ->where('school_id', '!=', $schedule->school_id)
            ->whereBetween('date', [$schedule->agreement->starts_on->toDateString(), $schedule->agreement->ends_on->toDateString()])
            ->whereHas('tutors', fn ($q) => $q->whereIn('tutor_id', $tutors->modelKeys()))
            ->with(['tutors:id,meeting_id,tutor_id', 'school:id,name'])
            ->limit(2000)
            ->get(['id', 'school_id', 'date', 'starts_at', 'ends_at']);

        $slots = [];
        foreach ($elsewhere as $m) {
            $slot = [
                'weekday' => $m->date->locale('id')->translatedFormat('l'),
                'day' => $m->date->dayOfWeekIso,
                'time' => $m->timeLabel(),
                'school' => (string) $m->school?->name,
            ];
            foreach ($m->tutors as $t) {
                $slots[$t->tutor_id][$slot['day'].$slot['time'].$slot['school']] = $slot;
            }
        }

        return $tutors->map(fn (Tutor $t) => [
            'id' => $t->id,
            'name' => $t->name,
            'availability' => 'Belum Mengisi',
            'other_schools' => collect($slots[$t->id] ?? [])->sortBy([['day', 'asc'], ['time', 'asc']])
                ->map(fn ($s) => ['weekday' => $s['weekday'], 'time' => $s['time'], 'school' => $s['school']])->values()->all(),
        ])->all();
    }
}
