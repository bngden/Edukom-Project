<?php

namespace App\Domain\Scheduling;

use App\Domain\Calendar\ClockTime;
use App\Domain\Calendar\SchoolCalendar;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Tutor\TutorAvailabilities;
use App\Enums\AvailabilityStatus;
use App\Enums\DeviceSource;
use App\Enums\MeetingStatus;
use App\Enums\Weekday;
use App\Enums\ScheduleCheckResult as R;
use App\Enums\TutorStatus;
use App\Models\LearningGroup;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\Schedule;
use App\Models\SchoolCooperation;
use App\Models\SchoolHour;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Sepuluh pemeriksaan per Pertemuan (AC-AD-07.5). Hasil: Lolos, Tidak Lolos beserta hal yang tidak terpenuhi, atau
 * Belum Diperiksa bila datanya belum dicatat (hal 10, AC-AD-07.7). Belum Diperiksa tidak menyebabkan Tidak Lolos.
 * Hanya membaca data; dipakai ulang saat penerbitan (AD-08).
 */
class ScheduleChecks
{
    public const TITLES = [
        'tutor_conflict' => '1. Tentor tidak bentrok',
        'group_conflict' => '2. Kelompok tidak bentrok',
        'gap' => '3. Jeda antarsekolah',
        'tutor_active' => '4. Tentor berstatus Aktif',
        'availability' => '5. Ketersediaan tentor',
        'cooperation' => '6. Dalam masa kerja sama',
        'calendar' => '7. Bukan libur nasional atau tanggal tidak efektif',
        'school_hours' => '8. Dalam jam sekolah',
        'not_past' => '9. Belum lewat',
        'laptops' => '10. Jumlah laptop',
    ];

    /**
     * Periksa Pertemuan Draf dan Siap Terbit satu jadwal. $statuses dan $meetingIds dipakai Daftar Tindak Lanjut
     * untuk memeriksa ulang Pertemuan Terbit tertentu (AD-15).
     *
     * @param  list<MeetingStatus>|null  $statuses
     * @param  list<int>|null  $meetingIds
     * @return array<int, array<string, array{result: R, messages: list<string>}>> meeting_id => key => hasil
     */
    public static function forSchedule(Schedule $schedule, ?array $statuses = null, ?array $meetingIds = null): array
    {
        $meetings = $schedule->meetings()
            ->whereIn('status', $statuses ?? [MeetingStatus::Draft, MeetingStatus::Ready])
            ->when($meetingIds !== null, fn ($q) => $q->whereIn('id', $meetingIds))
            ->with(['tutors.tutor.statusChanges'])
            ->get();

        if ($meetings->isEmpty()) {
            return [];
        }

        $schedule->loadMissing('school');
        $context = self::context($schedule, $meetings);
        $results = [];

        foreach ($meetings as $meeting) {
            $results[$meeting->id] = self::forMeeting($meeting, $context);
        }

        return $results;
    }

    /**
     * Ringkasan: Pertemuan Tidak Lolos beserta pesannya, dan jumlah pemeriksaan Belum Diperiksa.
     *
     * @param  array<int, array<string, array{result: R, messages: list<string>}>>  $results
     * @return array{failed: array<int, list<string>>, unchecked: int, passed: bool}
     */
    public static function summary(array $results): array
    {
        $failed = [];
        $unchecked = 0;

        foreach ($results as $meetingId => $checks) {
            foreach ($checks as $check) {
                if ($check['result'] === R::Failed) {
                    $failed[$meetingId] = [...($failed[$meetingId] ?? []), ...$check['messages']];
                }
                if ($check['result'] === R::Unchecked) {
                    $unchecked++;
                }
            }
        }

        return ['failed' => $failed, 'unchecked' => $unchecked, 'passed' => $results !== [] && $failed === []];
    }

    /**
     * Jumlah pemeriksaan jumlah laptop (hal 10) yang Belum Diperiksa; wajib dikonfirmasi sebelum terbit (AC-AD-08.2).
     *
     * @param  array<int, array<string, array{result: R, messages: list<string>}>>  $results
     */
    public static function uncheckedLaptops(array $results): int
    {
        return collect($results)->filter(fn (array $checks) => ($checks['laptops']['result'] ?? null) === R::Unchecked)->count();
    }

    /**
     * Rekap per hal: jumlah Pertemuan Lolos, Tidak Lolos, dan Belum Diperiksa (pratinjau AC-AD-08.1).
     *
     * @param  array<int, array<string, array{result: R, messages: list<string>}>>  $results
     * @return list<array{key: string, title: string, passed: int, failed: int, unchecked: int}>
     */
    public static function tally(array $results): array
    {
        return collect(self::TITLES)->map(function (string $title, string $key) use ($results) {
            $values = collect($results)->map(fn (array $checks) => $checks[$key]['result'] ?? null);

            return [
                'key' => $key,
                'title' => $title,
                'passed' => $values->filter(fn ($r) => $r === R::Passed)->count(),
                'failed' => $values->filter(fn ($r) => $r === R::Failed)->count(),
                'unchecked' => $values->filter(fn ($r) => $r === R::Unchecked)->count(),
            ];
        })->values()->all();
    }

    /**
     * Data bersama seluruh Pertemuan jadwal, agar pemeriksaan tidak mengulang query per Pertemuan.
     *
     * @param  Collection<int, Meeting>  $meetings
     * @return array<string, mixed>
     */
    private static function context(Schedule $schedule, Collection $meetings): array
    {
        $from = $meetings->min('date');
        $to = $meetings->max('date');
        $tutorIds = $meetings->flatMap(fn (Meeting $m) => $m->tutors->pluck('tutor_id'))->unique()->values()->all();
        $groupIds = $meetings->pluck('learning_group_id')->unique()->values()->all();

        // Pertemuan Draf, Siap Terbit, atau Terbit (jadwal ini maupun lainnya) dengan tentor atau kelompok yang sama.
        $others = Meeting::query()
            ->whereIn('status', MeetingStatus::occupying())
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->where(fn ($q) => $q->whereIn('learning_group_id', $groupIds)
                ->orWhereHas('tutors', fn ($t) => $t->whereIn('tutor_id', $tutorIds)))
            ->with(['tutors:id,meeting_id,tutor_id', 'school:id,name'])
            ->get(['id', 'school_id', 'learning_group_id', 'date', 'starts_at', 'ends_at'])
            ->groupBy(fn (Meeting $m) => $m->date->toDateString());

        $calendar = SchoolCalendar::between($schedule->school, $from, $to);

        return [
            'others' => $others,
            'hours' => SchoolCalendar::hours($schedule->school, $schedule->academic_year, $schedule->semester),
            'holidays' => $calendar['holidays']->keyBy(fn ($h) => $h->date->toDateString()),
            'non_effective' => $calendar['non_effective'],
            'cooperations' => SchoolCooperation::query()->where('school_id', $schedule->school_id)->get(['id', 'start_date', 'end_date']),
            'device_source' => $schedule->school->deviceSourceFor($schedule->academic_year),
            'gap_minutes' => app(PolicyParameters::class)->getOrNull('inter_school_gap_warning_minutes'),
            'group_classes' => LearningGroup::query()->whereIn('id', $groupIds)->with('division.classes')->get()
                ->mapWithKeys(fn (LearningGroup $g) => [$g->id => $g->division->classes]),
        ];
    }

    /**
     * @param  array<string, mixed>  $c
     * @return array<string, array{result: R, messages: list<string>}>
     */
    private static function forMeeting(Meeting $meeting, array $c): array
    {
        $sameDay = collect($c['others']->get($meeting->date->toDateString(), []))->reject(fn (Meeting $o) => $o->id === $meeting->id);

        return [
            'tutor_conflict' => self::tutorConflict($meeting, $sameDay),
            'group_conflict' => self::groupConflict($meeting, $sameDay),
            'gap' => self::gap($meeting, $sameDay, $c['gap_minutes']),
            'tutor_active' => self::tutorActive($meeting),
            'availability' => self::availability($meeting),
            'cooperation' => self::cooperation($meeting, $c['cooperations']),
            'calendar' => self::calendar($meeting, $c),
            'school_hours' => self::schoolHours($meeting, $c['hours']),
            'not_past' => self::notPast($meeting),
            // Hal 10: jumlah laptop Tersedia berasal dari inventaris (AD-30) yang belum dibangun → Belum Diperiksa.
            'laptops' => $c['device_source'] === DeviceSource::EdukomLaptop
                ? self::unchecked('Data laptop belum dicatat (inventaris perangkat belum tersedia).')
                : self::pass(),
        ];
    }

    /**
     * 1. Tentor tidak memiliki Pertemuan lain pada tanggal sama dengan jam yang sebagian atau seluruhnya sama.
     *
     * @param  Collection<int, Meeting>  $sameDay
     */
    private static function tutorConflict(Meeting $meeting, Collection $sameDay): array
    {
        $messages = [];

        foreach (self::overlapping($meeting, $sameDay) as $other) {
            $shared = array_intersect($meeting->tutors->pluck('tutor_id')->all(), $other->tutors->pluck('tutor_id')->all());

            foreach ($meeting->tutors->whereIn('tutor_id', $shared) as $mt) {
                $messages[] = "Tentor {$mt->tutor?->name} sudah mengajar di {$other->school?->name} pukul {$other->timeLabel()}.";
            }
        }

        return $messages === [] ? self::pass() : self::fail(array_values(array_unique($messages)));
    }

    /**
     * 2. Kelompok tidak memiliki Pertemuan lain pada tanggal sama dengan jam yang sebagian atau seluruhnya sama.
     *
     * @param  Collection<int, Meeting>  $sameDay
     */
    private static function groupConflict(Meeting $meeting, Collection $sameDay): array
    {
        $hit = self::overlapping($meeting, $sameDay)->firstWhere('learning_group_id', $meeting->learning_group_id);

        return $hit === null ? self::pass() : self::fail(["Kelompok sudah memiliki Pertemuan pukul {$hit->timeLabel()}."]);
    }

    /**
     * 3. Selisih waktu dengan Pertemuan tentor yang sama di sekolah lain pada hari yang sama tidak kurang dari jeda
     * antarsekolah. Irisan jam sudah ditangani hal 1.
     *
     * @param  Collection<int, Meeting>  $sameDay
     */
    private static function gap(Meeting $meeting, Collection $sameDay, mixed $gapMinutes): array
    {
        if ($gapMinutes === null) {
            return self::unchecked('Parameter jeda antarsekolah belum dikonfigurasi Owner.');
        }

        $gap = (int) $gapMinutes;
        $messages = [];

        foreach ($sameDay->where('school_id', '!=', $meeting->school_id) as $other) {
            $shared = array_intersect($meeting->tutors->pluck('tutor_id')->all(), $other->tutors->pluck('tutor_id')->all());

            if ($shared === []) {
                continue;
            }

            $between = $other->startMinutes() >= $meeting->endMinutes()
                ? $other->startMinutes() - $meeting->endMinutes()
                : $meeting->startMinutes() - $other->endMinutes();

            if ($between >= 0 && $between < $gap) {
                foreach ($meeting->tutors->whereIn('tutor_id', $shared) as $mt) {
                    $messages[] = "Jeda tentor {$mt->tutor?->name} dengan Pertemuan di {$other->school?->name} hanya {$between} menit (minimal {$gap} menit).";
                }
            }
        }

        return $messages === [] ? self::pass() : self::fail(array_values(array_unique($messages)));
    }

    /**
     * 4. Tentor berstatus Aktif pada tanggal Pertemuan.
     */
    private static function tutorActive(Meeting $meeting): array
    {
        $inactive = $meeting->tutors
            ->filter(fn (MeetingTutor $mt) => $mt->tutor?->statusOn($meeting->date) !== TutorStatus::Active)
            ->map(fn (MeetingTutor $mt) => $mt->tutor?->name);

        return $inactive->isEmpty() ? self::pass() : self::fail(['Tentor tidak berstatus Aktif pada tanggal ini: '.$inactive->join(', ').'.']);
    }

    /**
     * 5. Ketersediaan Tersedia (TN-01), atau Belum Mengisi disertai dasar koordinasi (AC-AD-07.6).
     * Tentor yang menyatakan Tidak Tersedia pada waktu itu selalu gagal, dengan atau tanpa dasar koordinasi.
     */
    private static function availability(Meeting $meeting): array
    {
        $problems = [];

        foreach ($meeting->tutors as $mt) {
            if ($mt->tutor === null) {
                continue;
            }

            $status = TutorAvailabilities::statusForMeeting($mt->tutor, $meeting);

            if ($status === AvailabilityStatus::Unavailable) {
                $problems[] = "Ketersediaan {$mt->tutor->name} Tidak Tersedia pada waktu ini.";
            } elseif ($status === AvailabilityStatus::NotFilled && blank($mt->coordination_note)) {
                $problems[] = "Ketersediaan {$mt->tutor->name} Belum Mengisi; catat dasar koordinasi dengan tentor.";
            }
        }

        return $problems === [] ? self::pass() : self::fail($problems);
    }

    /**
     * 6. Tanggal Pertemuan di dalam masa kerja sama sekolah.
     *
     * @param  Collection<int, SchoolCooperation>  $cooperations
     */
    private static function cooperation(Meeting $meeting, Collection $cooperations): array
    {
        $day = $meeting->date;

        return $cooperations->contains(fn (SchoolCooperation $co) => $day->gte($co->start_date) && $day->lte($co->end_date))
            ? self::pass()
            : self::fail(['Tanggal di luar masa kerja sama sekolah.']);
    }

    /**
     * 7. Bukan libur nasional dan bukan tanggal tidak efektif yang berlaku untuk kelompok.
     *
     * @param  array<string, mixed>  $c
     */
    private static function calendar(Meeting $meeting, array $c): array
    {
        $messages = [];

        if ($holiday = $c['holidays']->get($meeting->date->toDateString())) {
            $messages[] = "Libur nasional: {$holiday->name}.";
        }

        $classes = $c['group_classes']->get($meeting->learning_group_id, collect());

        foreach ($c['non_effective'] as $ne) {
            if ($ne->affects($meeting->date, $classes, $meeting->startMinutes(), $meeting->endMinutes())) {
                $messages[] = "Tanggal tidak efektif: {$ne->description}.";
            }
        }

        return $messages === [] ? self::pass() : self::fail($messages);
    }

    /**
     * 8. Seluruh rentang jam Pertemuan di dalam jam sekolah. Jam sekolah hari itu yang belum dicatat juga Tidak Lolos,
     * karena hanya hal 10 yang boleh Belum Diperiksa.
     *
     * @param  Collection<int, SchoolHour>  $hours
     */
    private static function schoolHours(Meeting $meeting, Collection $hours): array
    {
        // Hari kerja Senin–Sabtu (AC-AD-06.3); Minggu tidak pernah menjadi hari Pertemuan.
        if ($meeting->date->dayOfWeekIso === Weekday::Sunday->value) {
            return self::fail(['Hari Minggu bukan hari kerja; jadwalkan pada Senin sampai Sabtu.']);
        }

        $result = SchoolCalendar::checkSessionWithinHours(
            $hours, $meeting->date->dayOfWeekIso, $meeting->startMinutes(), $meeting->endMinutes() - $meeting->startMinutes(),
        );

        return match ($result) {
            SchoolCalendar::WITHIN => self::pass(),
            SchoolCalendar::OUTSIDE => self::fail(['Pukul '.$meeting->timeLabel().' di luar jam sekolah.']),
            default => self::fail(['Jam sekolah hari '.$meeting->date->locale('id')->translatedFormat('l').' belum dicatat.']),
        };
    }

    /**
     * 9. Tanggal dan jam mulai belum lewat (Asia/Jakarta).
     */
    private static function notPast(Meeting $meeting): array
    {
        $start = CarbonImmutable::parse($meeting->date->toDateString().' '.$meeting->starts_at, config('app.timezone'));

        return $start->isFuture() ? self::pass() : self::fail(['Jam mulai '.$start->format('d-m-Y H.i').' sudah lewat.']);
    }

    /**
     * @param  Collection<int, Meeting>  $sameDay
     * @return Collection<int, Meeting>
     */
    private static function overlapping(Meeting $meeting, Collection $sameDay): Collection
    {
        return $sameDay->filter(fn (Meeting $o) => ClockTime::overlaps($meeting->startMinutes(), $meeting->endMinutes(), $o->startMinutes(), $o->endMinutes()));
    }

    /**
     * @return array{result: R, messages: list<string>}
     */
    private static function pass(): array
    {
        return ['result' => R::Passed, 'messages' => []];
    }

    /**
     * @param  list<string>  $messages
     * @return array{result: R, messages: list<string>}
     */
    private static function fail(array $messages): array
    {
        return ['result' => R::Failed, 'messages' => $messages];
    }

    /**
     * @return array{result: R, messages: list<string>}
     */
    private static function unchecked(string $message): array
    {
        return ['result' => R::Unchecked, 'messages' => [$message]];
    }
}
