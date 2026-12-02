<?php

namespace App\Domain\Scheduling;

use App\Domain\Audit\Audit;
use App\Domain\Calendar\ClockTime;
use App\Domain\Calendar\SchoolCalendar;
use App\Domain\School\Schools;
use App\Enums\MeetingStatus;
use App\Enums\Semester;
use App\Enums\Weekday;
use App\Exceptions\ApiException;
use App\Models\LearningGroup;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\NationalHoliday;
use App\Models\ProgramAssignment;
use App\Models\ScheduleDraft;
use App\Models\School;
use App\Models\Tutor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Draf jadwal dan pembentukan Pertemuan (AC-AD-07.1, 07.2 / AC-ADM-08.1–08.3). Draf boleh disimpan walau
 * pemeriksaan belum terpenuhi; pemeriksaan ada di ScheduleChecks. Penerbitan dikerjakan pada TA2.3b.
 */
class ScheduleDrafts
{
    /**
     * @param  array{academic_year: string, semester: string, program_assignment_id: int, learning_group_id: int, tutor_id: int, second_tutor_id?: int|null, starts_at: string, weekday?: int|null, first_date: string, last_date?: string|null, coordination_notes?: array<int, string|null>}  $data
     */
    public static function create(School $school, array $data): ScheduleDraft
    {
        return DB::transaction(function () use ($school, $data) {
            Schools::assertActive($school);
            $attributes = self::validated($school, $data);

            $draft = ScheduleDraft::query()->create([...$attributes, 'school_id' => $school->id, 'status' => 'draft', 'created_by' => auth()->id()]);
            self::buildMeetings($draft, $data['coordination_notes'] ?? []);

            Audit::record('schedule_draft.created', self::subject($draft), null, self::snapshot($draft));

            return $draft;
        });
    }

    /**
     * Ubah draf: atribut diganti lalu Pertemuan dibentuk ulang. Pertemuan pada tanggal yang tetap dipakai
     * dipertahankan (id_pertemuan tetap, AC-ADM-08.2); yang tidak lagi dihasilkan pola dihapus karena masih Draf.
     *
     * @param  array<string, mixed>  $data
     */
    public static function update(ScheduleDraft $draft, array $data): ScheduleDraft
    {
        return DB::transaction(function () use ($draft, $data) {
            $draft = self::lockedDraft($draft);
            $before = self::snapshot($draft);

            $draft->update(self::validated($draft->school, $data));
            self::buildMeetings($draft, $data['coordination_notes'] ?? []);

            Audit::record('schedule_draft.updated', self::subject($draft), $before, self::snapshot($draft->refresh()));

            return $draft;
        });
    }

    /**
     * Hapus draf yang belum terbit beserta Pertemuan drafnya.
     */
    public static function delete(ScheduleDraft $draft): void
    {
        DB::transaction(function () use ($draft) {
            $draft = self::lockedDraft($draft);
            Audit::record('schedule_draft.deleted', self::subject($draft), self::snapshot($draft), null);
            $draft->meetings()->each(fn (Meeting $m) => $m->delete());
            $draft->delete();
        });
    }

    /**
     * Tanggal hasil pola mingguan atau satu tanggal, beserta tanggal yang dilewati karena libur nasional atau tanggal
     * tidak efektif dan alasannya (AC-AD-07.1 / AC-ADM-08.2).
     *
     * @return array{dates: list<string>, skipped: list<array{date: string, reason: string}>}
     */
    public static function datesFor(ScheduleDraft $draft): array
    {
        $first = $draft->first_date;
        $last = $draft->last_date;
        $candidates = [];

        if ($draft->weekday === null) {
            $candidates[] = $first;
        } else {
            $day = $first->addDays(($draft->weekday->value - $first->dayOfWeekIso + 7) % 7);
            for (; $day->lte($last); $day = $day->addWeek()) {
                $candidates[] = $day;
            }
        }

        $calendar = SchoolCalendar::between($draft->school, $first, $last);
        $holidays = $calendar['holidays']->keyBy(fn (NationalHoliday $h) => $h->date->toDateString());
        $classes = $draft->group->division->classes;
        $start = ClockTime::toMinutes($draft->starts_at);
        $end = $start + (int) SchoolCalendar::sessionMinutes($first);

        $dates = [];
        $skipped = [];

        foreach ($candidates as $date) {
            $key = $date->toDateString();

            if ($holiday = $holidays->get($key)) {
                $skipped[] = ['date' => $key, 'reason' => "Libur nasional: {$holiday->name}"];

                continue;
            }

            $hit = $calendar['non_effective']->first(fn ($ne) => $ne->affects($date, $classes, $start, $end));

            if ($hit !== null) {
                $skipped[] = ['date' => $key, 'reason' => "Tanggal tidak efektif: {$hit->description}"];

                continue;
            }

            $dates[] = $key;
        }

        return ['dates' => $dates, 'skipped' => $skipped];
    }

    /**
     * Bentuk Pertemuan Draf untuk setiap tanggal; tanggal yang sudah punya Pertemuan tidak digandakan.
     *
     * @param  array<int, string|null>  $coordinationNotes  tutor_id => dasar koordinasi (ketersediaan Belum Mengisi)
     */
    private static function buildMeetings(ScheduleDraft $draft, array $coordinationNotes): void
    {
        $draft->load(['school', 'group.division.classes']);
        $duration = SchoolCalendar::sessionMinutes($draft->first_date);

        if ($duration === null) {
            throw ApiException::conflict('Durasi sesi belum dikonfigurasi Owner, jadi jam selesai belum dapat dihitung.', [], 'SESSION_DURATION_NOT_CONFIGURED');
        }

        ['dates' => $dates, 'skipped' => $skipped] = self::datesFor($draft);
        $draft->forceFill(['skipped_dates' => $skipped])->save();

        $start = ClockTime::toMinutes($draft->starts_at);
        $endsAt = ClockTime::toStorage(ClockTime::format($start + $duration));
        $existing = $draft->meetings()->get()->keyBy(fn (Meeting $m) => $m->date->toDateString());

        // Pertemuan Draf yang tidak lagi dihasilkan pola dihapus; yang tetap dipakai dipertahankan.
        $existing->reject(fn (Meeting $m, string $date) => in_array($date, $dates, true))
            ->each(fn (Meeting $m) => $m->status === MeetingStatus::Draft ? $m->delete() : null);

        $tutorIds = $draft->tutorIds();

        foreach ($dates as $date) {
            $meeting = $existing->get($date) ?? new Meeting(['schedule_draft_id' => $draft->id, 'date' => $date, 'status' => MeetingStatus::Draft]);

            $meeting->fill([
                'school_id' => $draft->school_id,
                'program_assignment_id' => $draft->program_assignment_id,
                'learning_group_id' => $draft->learning_group_id,
                'starts_at' => ClockTime::toStorage($draft->starts_at),
                'ends_at' => $endsAt,
            ])->save();

            $meeting->tutors()->whereNotIn('tutor_id', $tutorIds)->delete();

            foreach ($tutorIds as $position => $tutorId) {
                $note = $coordinationNotes[$tutorId] ?? null;

                MeetingTutor::query()->updateOrCreate(
                    ['meeting_id' => $meeting->id, 'tutor_id' => $tutorId],
                    [
                        'position' => $position + 1,
                        'coordination_note' => filled($note) ? trim($note) : null,
                        // Ketersediaan belum dikonfirmasi tentor (ADM-06 belum ada), AC-ADM-08.8.
                        'availability_unconfirmed' => true,
                    ],
                );
            }
        }

        $draft->unsetRelation('meetings');
    }

    /**
     * Validasi isi draf terhadap data: semester, penetapan program, kelompok, tentor, jam, dan rentang pola.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function validated(School $school, array $data): array
    {
        $semester = Semester::from($data['semester']);
        $assignment = ProgramAssignment::query()->find($data['program_assignment_id']);
        $group = LearningGroup::query()->with('division')->find($data['learning_group_id']);

        if ($assignment === null || $assignment->school_id !== $school->id) {
            throw ApiException::validation('Pilih penetapan program milik sekolah ini.', ['program_assignment_id' => ['Pilih penetapan program milik sekolah ini.']]);
        }

        if ($group === null || $group->division->school_id !== $school->id) {
            throw ApiException::validation('Pilih kelompok milik sekolah ini.', ['learning_group_id' => ['Pilih kelompok milik sekolah ini.']]);
        }

        // Satu atau dua tentor yang berbeda (AC-AD-07.2 / AC-ADM-08.3).
        $second = $data['second_tutor_id'] ?? null;
        if ($second !== null && (int) $second === (int) $data['tutor_id']) {
            throw ApiException::validation('Tentor kedua harus berbeda dari tentor pertama.', ['second_tutor_id' => ['Pilih tentor yang berbeda.']]);
        }

        $found = Tutor::query()->whereIn('id', array_filter([$data['tutor_id'], $second]))->count();
        if ($found !== count(array_filter([$data['tutor_id'], $second]))) {
            throw ApiException::validation('Tentor tidak ditemukan.', ['tutor_id' => ['Pilih tentor yang terdaftar.']]);
        }

        $first = CarbonImmutable::parse($data['first_date']);
        $weekday = $data['weekday'] ?? null;
        $last = $weekday === null ? $first : CarbonImmutable::parse($data['last_date'] ?? $data['first_date']);

        // Pola wajib di dalam semester yang dipilih (AC-ADM-08.1). Batas semester mengikuti asumsi tahun ajaran AD-01:
        // Ganjil 1 Juli – 31 Desember, Genap 1 Januari – 30 Juni.
        [$semesterStart, $semesterEnd] = self::semesterBounds($data['academic_year'], $semester);

        if ($first->lt($semesterStart) || $last->gt($semesterEnd)) {
            throw ApiException::validation(
                'Tanggal jadwal harus di dalam semester '.$semester->label().' '.$data['academic_year'].' ('.$semesterStart->toDateString().' sampai '.$semesterEnd->toDateString().').',
                ['first_date' => ['Tanggal di luar semester yang dipilih.']],
            );
        }

        return [
            'academic_year' => $data['academic_year'],
            'semester' => $semester,
            'program_assignment_id' => $assignment->id,
            'learning_group_id' => $group->id,
            'tutor_id' => (int) $data['tutor_id'],
            'second_tutor_id' => $second === null ? null : (int) $second,
            'starts_at' => ClockTime::toStorage($data['starts_at']),
            'weekday' => $weekday === null ? null : Weekday::from((int) $weekday),
            'first_date' => $first->toDateString(),
            'last_date' => $last->toDateString(),
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function semesterBounds(string $academicYear, Semester $semester): array
    {
        [$firstYear, $secondYear] = array_map('intval', explode('/', $academicYear));

        return $semester === Semester::Odd
            ? [CarbonImmutable::create($firstYear, 7, 1)->startOfDay(), CarbonImmutable::create($firstYear, 12, 31)->startOfDay()]
            : [CarbonImmutable::create($secondYear, 1, 1)->startOfDay(), CarbonImmutable::create($secondYear, 6, 30)->startOfDay()];
    }

    private static function lockedDraft(ScheduleDraft $draft): ScheduleDraft
    {
        $draft = $draft->newQuery()->lockForUpdate()->with('school')->findOrFail($draft->id);

        if ($draft->isPublished()) {
            throw ApiException::conflict('Draf sudah terbit; ubah Pertemuan lewat penjadwalan ulang.', [], 'SCHEDULE_DRAFT_PUBLISHED');
        }

        return $draft;
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(ScheduleDraft $draft): array
    {
        $draft->loadMissing(['group', 'tutor', 'secondTutor']);

        return [
            'period' => $draft->academic_year.' '.$draft->semester->label(),
            'group' => $draft->group?->name,
            'tutors' => array_values(array_filter([$draft->tutor?->name, $draft->secondTutor?->name])),
            'starts_at' => ClockTime::format($draft->starts_at),
            'pattern' => $draft->weekday === null
                ? $draft->first_date->toDateString()
                : $draft->weekday->label().' '.$draft->first_date->toDateString().' s.d. '.$draft->last_date->toDateString(),
            'meetings' => $draft->meetings()->count(),
        ];
    }

    /**
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(ScheduleDraft $draft): array
    {
        $draft->loadMissing(['school', 'group']);

        return [
            'type' => (new School)->getMorphClass(),
            'id' => $draft->school_id,
            'label' => $draft->school->name.' — draf jadwal '.$draft->group?->name.' '.$draft->academic_year.' '.$draft->semester->label(),
        ];
    }
}
