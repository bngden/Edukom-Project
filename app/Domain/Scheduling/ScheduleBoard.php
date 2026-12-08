<?php

namespace App\Domain\Scheduling;

use App\Domain\Calendar\ClockTime;
use App\Enums\DeviceSource;
use App\Enums\MeetingStatus;
use App\Enums\ScheduleCheckResult;
use App\Enums\TutorStatus;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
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

    /**
     * Pratinjau penerbitan (AC-AD-08.1): Pertemuan per kelompok dibanding target, beban tentor per pekan, kebutuhan
     * laptop per tanggal, dan rekap sepuluh pemeriksaan. Kebutuhan laptop satu Pertemuan = ceil(anggota kelompok ÷
     * siswa per laptop) (SRS lama AC-ADM-08.4); Pertemuan yang jamnya bertumpuk dijumlahkan. Laptop Tersedia belum
     * dicatat (AD-30).
     *
     * @param  array{meetings: Collection<int, Meeting>, results: array<int, array<string, mixed>>}  $board  hasil for()
     * @return array<string, mixed>
     */
    public static function preview(Schedule $schedule, array $board): array
    {
        $schedule->loadMissing('school')->load(['agreement.rows.program:id,code,name,planned_meetings', 'agreement.rows.group:id,name']);
        $meetings = $board['meetings']->where('status', '!=', MeetingStatus::Cancelled);
        $results = $board['results'];

        return [
            'targets' => self::targets($schedule, $meetings),
            'tutor_weeks' => self::tutorWeeks($meetings),
            'laptops' => self::laptops($schedule, $meetings),
            'checks' => ScheduleChecks::tally($results),
            'passed_meetings' => collect($results)->reject(fn ($checks) => collect($checks)->contains(fn ($c) => $c['result'] === ScheduleCheckResult::Failed))->count(),
            'total_meetings' => count($results),
            'unchecked_laptops' => ScheduleChecks::uncheckedLaptops($results),
        ];
    }

    /**
     * @param  Collection<int, Meeting>  $meetings
     * @return list<array{group: string, program: string, program_name: string, count: int, target: int, shortfall: int}>
     */
    private static function targets(Schedule $schedule, Collection $meetings): array
    {
        $counts = $meetings->countBy(fn (Meeting $m) => $m->learning_group_id.'|'.$m->program_id);

        return $schedule->agreement->rows
            ->unique(fn (ScheduleAgreementRow $r) => $r->learning_group_id.'|'.$r->program_id)
            ->map(function (ScheduleAgreementRow $r) use ($counts) {
                $count = (int) ($counts[$r->learning_group_id.'|'.$r->program_id] ?? 0);
                $target = (int) $r->program?->planned_meetings;

                return [
                    'group' => (string) $r->group?->name,
                    'program' => (string) $r->program?->code,
                    'program_name' => (string) $r->program?->name,
                    'count' => $count,
                    'target' => $target,
                    'shortfall' => max(0, $target - $count),
                ];
            })->values()->all();
    }

    /**
     * Jumlah Pertemuan setiap tentor per pekan (Senin awal pekan).
     *
     * @param  Collection<int, Meeting>  $meetings
     * @return array{weeks: list<string>, tutors: list<array{name: string, counts: array<string, int>, max: int}>}
     */
    private static function tutorWeeks(Collection $meetings): array
    {
        $weeks = $meetings->map(fn (Meeting $m) => $m->date->startOfWeek()->toDateString())->unique()->sort()->values();
        $byTutor = [];

        foreach ($meetings as $m) {
            $week = $m->date->startOfWeek()->toDateString();
            foreach ($m->tutors as $t) {
                $byTutor[$t->tutor_id]['name'] = (string) $t->tutor?->name;
                $byTutor[$t->tutor_id]['counts'][$week] = ($byTutor[$t->tutor_id]['counts'][$week] ?? 0) + 1;
            }
        }

        return [
            'weeks' => $weeks->all(),
            'tutors' => collect($byTutor)->map(fn ($t) => [...$t, 'max' => max($t['counts'])])->sortBy('name')->values()->all(),
        ];
    }

    /**
     * Kebutuhan laptop per tanggal: puncak jumlah laptop yang dipakai bersamaan.
     *
     * @param  Collection<int, Meeting>  $meetings
     * @return array{school_devices: bool, dates: list<array{date: string, need: int, overlap: bool, groups: list<string>, time: string}>, available: int|null}
     */
    private static function laptops(Schedule $schedule, Collection $meetings): array
    {
        if ($schedule->school->deviceSourceFor($schedule->academic_year) === DeviceSource::SchoolComputer) {
            return ['school_devices' => true, 'dates' => [], 'available' => null];
        }

        $groups = LearningGroup::query()->whereIn('id', $meetings->pluck('learning_group_id')->unique())
            ->with('division:id,students_per_laptop')->get(['id', 'name', 'group_division_id'])->keyBy('id');
        $memberships = GroupMembership::query()->whereIn('learning_group_id', $groups->keys())
            ->limit(5000)->get(['learning_group_id', 'effective_from', 'ended_on'])->groupBy('learning_group_id');

        $need = function (Meeting $m) use ($groups, $memberships): int {
            $members = collect($memberships->get($m->learning_group_id, []))->filter(fn (GroupMembership $gm) => ($gm->effective_from === null || $gm->effective_from->lte($m->date))
                && ($gm->ended_on === null || $gm->ended_on->gt($m->date)))->count();
            $perLaptop = max(1, (int) $groups[$m->learning_group_id]?->division?->students_per_laptop);

            return (int) ceil($members / $perLaptop);
        };

        $dates = $meetings->groupBy(fn (Meeting $m) => $m->date->toDateString())->map(function (Collection $day, string $date) use ($need, $groups) {
            $peak = ['need' => 0, 'members' => collect()];

            foreach ($day as $m) {
                $concurrent = $day->filter(fn (Meeting $o) => ClockTime::overlaps($m->startMinutes(), $m->endMinutes(), $o->startMinutes(), $o->endMinutes()));
                $sum = $concurrent->sum($need);

                if ($sum > $peak['need']) {
                    $peak = ['need' => $sum, 'members' => $concurrent];
                }
            }

            return [
                'date' => $date,
                'need' => $peak['need'],
                'overlap' => $peak['members']->count() > 1,
                'groups' => $peak['members']->map(fn (Meeting $m) => (string) $groups[$m->learning_group_id]?->name)->values()->all(),
                'time' => $peak['members']->count() > 1
                    ? ClockTime::format($peak['members']->max(fn (Meeting $m) => $m->startMinutes())).'–'.ClockTime::format($peak['members']->min(fn (Meeting $m) => $m->endMinutes()))
                    : (string) $peak['members']->first()?->timeLabel(),
            ];
        })->sortKeys()->values();

        return ['school_devices' => false, 'dates' => $dates->all(), 'available' => null];
    }
}
