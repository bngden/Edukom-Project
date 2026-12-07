<?php

namespace App\Domain\Scheduling;

use App\Domain\Calendar\ClockTime;
use App\Domain\Calendar\SchoolCalendar;
use App\Domain\Policy\PolicyParameters;
use App\Enums\DeviceSource;
use App\Enums\GroupDivisionStatus;
use App\Enums\MeetingStatus;
use App\Enums\ScheduleCheckResult as R;
use App\Enums\TutorStatus;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleDraft;
use App\Models\SchoolCooperation;
use App\Models\StudentEnrollment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Pemeriksaan publikasi per Pertemuan (AC-AD-07.4 / AC-ADM-08.5 a–k). Setiap pemeriksaan menghasilkan Lolos,
 * Ditolak (beserta alasan), atau Belum Diperiksa bila datanya belum tersedia (AC-ADM-08.7). Belum Diperiksa tidak
 * menghalangi penerbitan. Hanya membaca data.
 */
class ScheduleChecks
{
    /** Urutan dan judul pemeriksaan, sesuai huruf AC-ADM-08.5. */
    public const TITLES = [
        'scope' => 'a. Program aktif dan kelompok Final sesuai sekolah dan tahun ajaran',
        'coverage' => 'b. Tingkat kelas anggota sesuai sasaran program',
        'agreement' => 'c. Kesepakatan jadwal Lengkap dan masa kerja sama',
        'not_past' => 'd. Jam mulai belum lewat',
        'tutor_active' => 'e. Tentor aktif',
        'conflict' => 'f. Tidak bentrok dengan Pertemuan terbit lain',
        'gap' => 'g. Jeda antarsekolah',
        'school_hours' => 'h. Jam sekolah, libur, dan tanggal tidak efektif',
        'availability' => 'i–j. Ketersediaan tentor',
        'laptops' => 'k. Kebutuhan laptop',
    ];

    /**
     * Periksa seluruh Pertemuan satu draf.
     *
     * @return array<int, array<string, array{result: R, messages: list<string>}>> meeting_id => key => hasil
     */
    public static function forDraft(ScheduleDraft $draft): array
    {
        $draft->loadMissing(['school', 'program', 'group.division.classes', 'meetings.tutors.tutor.statusChanges']);
        $context = self::context($draft);
        $results = [];

        foreach ($draft->meetings->where('status', MeetingStatus::Draft) as $meeting) {
            $results[$meeting->id] = self::forMeeting($meeting, $context);
        }

        return $results;
    }

    /**
     * Ringkasan: Pertemuan yang Ditolak beserta alasannya, dan jumlah pemeriksaan Belum Diperiksa (AC-ADM-08.9).
     *
     * @param  array<int, array<string, array{result: R, messages: list<string>}>>  $results
     * @return array{failed: array<int, list<string>>, unchecked: int, publishable: bool}
     */
    public static function summary(array $results): array
    {
        $failed = [];
        $unchecked = 0;

        foreach ($results as $meetingId => $checks) {
            foreach ($checks as $key => $check) {
                if ($check['result'] === R::Failed) {
                    foreach ($check['messages'] as $message) {
                        $failed[$meetingId][] = $message;
                    }
                }
                if ($check['result'] === R::Unchecked) {
                    $unchecked++;
                }
            }
        }

        return ['failed' => $failed, 'unchecked' => $unchecked, 'publishable' => $results !== [] && $failed === []];
    }

    /**
     * Data bersama untuk seluruh Pertemuan satu draf, agar pemeriksaan tidak mengulang query per Pertemuan.
     *
     * @return array<string, mixed>
     */
    private static function context(ScheduleDraft $draft): array
    {
        $dates = $draft->meetings->pluck('date');
        $from = $dates->min() ?? $draft->first_date;
        $to = $dates->max() ?? $draft->last_date;
        $tutorIds = $draft->tutorIds();
        $groupId = $draft->learning_group_id;

        // Pertemuan TERBIT lain dalam rentang tanggal draf yang melibatkan tentor atau kelompok yang sama (f, g).
        $others = Meeting::query()
            ->where('status', MeetingStatus::Published)
            ->where('schedule_draft_id', '!=', $draft->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->where(fn ($q) => $q->where('learning_group_id', $groupId)
                ->orWhereHas('tutors', fn ($t) => $t->whereIn('tutor_id', $tutorIds)))
            ->with(['tutors:id,meeting_id,tutor_id', 'school:id,name'])
            ->get(['id', 'school_id', 'learning_group_id', 'date', 'starts_at', 'ends_at']);

        $semester = $draft->semester;
        $calendar = SchoolCalendar::between($draft->school, $from, $to);

        return [
            'draft' => $draft,
            'others' => $others,
            'hours' => SchoolCalendar::hours($draft->school, $draft->academic_year, $semester),
            'holidays' => $calendar['holidays']->keyBy(fn ($h) => $h->date->toDateString()),
            'non_effective' => $calendar['non_effective'],
            // Hanya versi terbaru yang Lengkap yang dapat dipakai menyusun jadwal (AC-AD-06.8).
            'agreement_complete' => ScheduleAgreement::query()
                ->where('school_id', $draft->school_id)
                ->where('academic_year', $draft->academic_year)
                ->where('semester', $semester)
                ->whereDoesntHave('supersededBy')
                ->withCount('rows')
                ->limit(20)
                ->get()
                ->contains(fn (ScheduleAgreement $a) => $a->isComplete()),
            'cooperations' => SchoolCooperation::query()
                ->where('school_id', $draft->school_id)
                ->get(['id', 'start_date', 'end_date']),
            // Sumber perangkat dari kerja sama tahun ajaran draf (AC-AD-01.5, AC-AD-01.10).
            'device_source' => $draft->school->deviceSourceFor($draft->academic_year),
            'gap_minutes' => app(PolicyParameters::class)->getOrNull('inter_school_gap_warning_minutes'),
            'group_classes' => $draft->group->division->classes,
        ];
    }

    /**
     * @param  array<string, mixed>  $c
     * @return array<string, array{result: R, messages: list<string>}>
     */
    private static function forMeeting(Meeting $meeting, array $c): array
    {
        return [
            'scope' => self::scope($c['draft']),
            'coverage' => self::coverage($meeting, $c['draft']),
            'agreement' => self::agreement($meeting, $c),
            'not_past' => self::notPast($meeting),
            'tutor_active' => self::tutorActive($meeting),
            'conflict' => self::conflict($meeting, $c),
            'gap' => self::gap($meeting, $c),
            'school_hours' => self::schoolHours($meeting, $c),
            'availability' => self::availability($meeting),
            // k: laptop layak pakai berasal dari modul Aset (AD-29), belum tersedia → Belum Diperiksa (AC-ADM-08.7).
            'laptops' => $c['device_source'] === DeviceSource::SchoolComputer
                ? self::pass()
                : self::unchecked('Jumlah laptop layak pakai belum tersedia (modul Aset belum aktif).'),
        ];
    }

    /**
     * a. Program aktif dari katalog; kelompok dari pembagian Final sekolah dan tahun ajaran jadwal.
     */
    private static function scope(ScheduleDraft $draft): array
    {
        $messages = [];
        $division = $draft->group->division;

        if (! $draft->program->is_active) {
            $messages[] = "Program {$draft->program->code} sudah nonaktif.";
        }
        if ($division->school_id !== $draft->school_id || $division->academic_year !== $draft->academic_year) {
            $messages[] = 'Kelompok bukan milik sekolah atau tahun ajaran jadwal ini.';
        }
        if ($division->status !== GroupDivisionStatus::Final) {
            $messages[] = 'Pembagian kelompok masih Draf; tetapkan Final terlebih dahulu.';
        }

        return $messages === [] ? self::pass() : self::fail($messages);
    }

    /**
     * b. Tingkat kelas seluruh anggota kelompok pada tanggal Pertemuan di dalam tingkat sasaran program
     * (AC-AD-06.7); siswa penyebab ditampilkan.
     */
    private static function coverage(Meeting $meeting, ScheduleDraft $draft): array
    {
        $date = $meeting->date;
        $program = $draft->program;

        $memberIds = GroupMembership::query()
            ->where('learning_group_id', $draft->learning_group_id)
            ->where(fn ($q) => GroupMembership::applyActiveOn($q, $date))
            ->pluck('student_id');

        if ($memberIds->isEmpty()) {
            return self::fail(['Kelompok tidak memiliki anggota pada tanggal ini.']);
        }

        $outside = StudentEnrollment::query()
            ->whereIn('student_id', $memberIds)
            ->where('school_id', $draft->school_id)
            ->where('academic_year', $draft->academic_year)
            ->whereHas('schoolClass', fn ($q) => $q->whereNotBetween('grade', [$program->min_grade, $program->max_grade]))
            ->with('student:id,name')
            ->get()
            ->map(fn ($e) => $e->student?->name)
            ->filter()
            ->values();

        return $outside->isEmpty()
            ? self::pass()
            : self::fail(["Siswa di luar sasaran {$program->code} ({$program->gradeLabel()}): ".$outside->take(5)->join(', ').($outside->count() > 5 ? ' dan '.($outside->count() - 5).' lainnya' : '').'.']);
    }

    /**
     * c. Kesepakatan jadwal Lengkap (versi terbaru) untuk semester ini, dan tanggal di dalam masa kerja sama.
     *
     * @param  array<string, mixed>  $c
     */
    private static function agreement(Meeting $meeting, array $c): array
    {
        $messages = [];

        if (! $c['agreement_complete']) {
            $messages[] = 'Belum ada kesepakatan jadwal berstatus Lengkap untuk semester ini.';
        }

        $day = $meeting->date;
        $within = $c['cooperations']->contains(fn (SchoolCooperation $co) => $day->gte($co->start_date) && $day->lte($co->end_date));

        if (! $within) {
            $messages[] = 'Tanggal di luar masa kerja sama sekolah.';
        }

        return $messages === [] ? self::pass() : self::fail($messages);
    }

    /**
     * d. Jam mulai Pertemuan belum lewat (Asia/Jakarta).
     */
    private static function notPast(Meeting $meeting): array
    {
        $start = CarbonImmutable::parse($meeting->date->toDateString().' '.$meeting->starts_at, config('app.timezone'));

        return $start->isFuture() ? self::pass() : self::fail(['Jam mulai '.$start->format('d-m-Y H.i').' sudah lewat.']);
    }

    /**
     * e. Tentor tidak Nonaktif pada tanggal Pertemuan.
     */
    private static function tutorActive(Meeting $meeting): array
    {
        $inactive = $meeting->tutors
            ->filter(fn (MeetingTutor $mt) => $mt->tutor?->statusOn($meeting->date) === TutorStatus::Inactive)
            ->map(fn (MeetingTutor $mt) => $mt->tutor->name);

        return $inactive->isEmpty() ? self::pass() : self::fail(['Tentor nonaktif pada tanggal ini: '.$inactive->join(', ').'.']);
    }

    /**
     * f. Tentor atau kelompok sudah punya Pertemuan TERBIT lain yang jamnya beririsan, termasuk sebagian
     * ([mulai, selesai), AC-ADM-08.6).
     *
     * @param  array<string, mixed>  $c
     */
    private static function conflict(Meeting $meeting, array $c): array
    {
        $messages = [];
        $tutorIds = $meeting->tutors->pluck('tutor_id')->all();

        foreach (self::sameDay($meeting, $c['others']) as $other) {
            if (! ClockTime::overlaps($meeting->startMinutes(), $meeting->endMinutes(), $other->startMinutes(), $other->endMinutes())) {
                continue;
            }

            $where = $other->school?->name.' '.$other->timeLabel();

            if ($other->learning_group_id === $meeting->learning_group_id) {
                $messages[] = "Kelompok sudah memiliki Pertemuan pada {$where}.";
            }

            $shared = array_intersect($tutorIds, $other->tutors->pluck('tutor_id')->all());
            foreach ($meeting->tutors->whereIn('tutor_id', $shared) as $mt) {
                $messages[] = "Tentor {$mt->tutor?->name} sudah mengajar pada {$where}.";
            }
        }

        return $messages === [] ? self::pass() : self::fail(array_values(array_unique($messages)));
    }

    /**
     * g. Jeda antara dua Pertemuan tentor yang sama di sekolah berbeda tidak kurang dari parameter jeda antarsekolah.
     *
     * @param  array<string, mixed>  $c
     */
    private static function gap(Meeting $meeting, array $c): array
    {
        if ($c['gap_minutes'] === null) {
            return self::unchecked('Parameter jeda antarsekolah belum dikonfigurasi Owner.');
        }

        $gap = (int) $c['gap_minutes'];
        $messages = [];
        $tutorIds = $meeting->tutors->pluck('tutor_id')->all();

        foreach (self::sameDay($meeting, $c['others']) as $other) {
            if ($other->school_id === $meeting->school_id) {
                continue;
            }

            $shared = array_intersect($tutorIds, $other->tutors->pluck('tutor_id')->all());

            if ($shared === []) {
                continue;
            }

            $between = $other->startMinutes() >= $meeting->endMinutes()
                ? $other->startMinutes() - $meeting->endMinutes()
                : $meeting->startMinutes() - $other->endMinutes();

            // Irisan sudah ditolak pemeriksaan f; di sini hanya jeda yang kurang.
            if ($between >= 0 && $between < $gap) {
                foreach ($meeting->tutors->whereIn('tutor_id', $shared) as $mt) {
                    $messages[] = "Jeda tentor {$mt->tutor?->name} ke {$other->school?->name} hanya {$between} menit (minimal {$gap} menit).";
                }
            }
        }

        return $messages === [] ? self::pass() : self::fail(array_values(array_unique($messages)));
    }

    /**
     * h. Sesi muat utuh dalam satu rentang jam sekolah; tidak pada libur nasional atau tanggal tidak efektif.
     * Jam sekolah yang belum dicatat = Belum Diperiksa (AC-ADM-08.7), tetapi libur dan tanggal tidak efektif tetap
     * diperiksa.
     *
     * @param  array<string, mixed>  $c
     */
    private static function schoolHours(Meeting $meeting, array $c): array
    {
        $messages = [];
        $key = $meeting->date->toDateString();

        if ($holiday = $c['holidays']->get($key)) {
            $messages[] = "Tanggal ini libur nasional: {$holiday->name}.";
        }

        foreach ($c['non_effective'] as $ne) {
            if ($ne->affects($meeting->date, $c['group_classes'], $meeting->startMinutes(), $meeting->endMinutes())) {
                $messages[] = "Terkena tanggal tidak efektif: {$ne->description}.";
            }
        }

        $hours = SchoolCalendar::checkSessionWithinHours(
            $c['hours'], $meeting->date->dayOfWeekIso, $meeting->startMinutes(), $meeting->endMinutes() - $meeting->startMinutes(),
        );

        if ($hours === SchoolCalendar::OUTSIDE) {
            $messages[] = 'Jam '.$meeting->timeLabel().' tidak muat dalam satu rentang jam sekolah.';
        }

        if ($messages !== []) {
            return self::fail($messages);
        }

        return $hours === SchoolCalendar::UNCHECKED
            ? self::unchecked('Jam sekolah hari '.$meeting->date->locale('id')->translatedFormat('l').' belum dicatat.')
            : self::pass();
    }

    /**
     * i–j. Ketersediaan tentor (ADM-06) belum dibangun, jadi setiap tentor berklasifikasi Belum Mengisi: tentor
     * hanya dapat dijadwalkan bila Admin mencatat dasar koordinasi (AC-AD-07.5 / AC-ADM-08.5 j).
     */
    private static function availability(Meeting $meeting): array
    {
        $missing = $meeting->tutors
            ->filter(fn (MeetingTutor $mt) => blank($mt->coordination_note))
            ->map(fn (MeetingTutor $mt) => $mt->tutor?->name);

        return $missing->isEmpty()
            ? self::pass()
            : self::fail(['Ketersediaan '.$missing->join(', ').' Belum Mengisi; catat dasar koordinasi dengan tentor.']);
    }

    /**
     * @param  Collection<int, Meeting>  $others
     * @return Collection<int, Meeting>
     */
    private static function sameDay(Meeting $meeting, Collection $others): Collection
    {
        return $others->filter(fn (Meeting $o) => $o->id !== $meeting->id && $o->date->equalTo($meeting->date));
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
