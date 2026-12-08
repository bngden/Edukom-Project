<?php

namespace App\Domain\Calendar;

use App\Domain\Audit\Audit;
use App\Domain\Scheduling\Schedules;
use App\Domain\School\Schools;
use App\Enums\GroupDivisionStatus;
use App\Enums\Semester;
use App\Enums\Weekday;
use App\Exceptions\ApiException;
use App\Models\LearningGroup;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use App\Models\School;
use App\Models\SchoolCooperation;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Kesepakatan jadwal dari blangko sekolah (AC-AD-06.4–06.9).
 *
 * Kesepakatan Belum Lengkap boleh diubah langsung sampai lengkap. Kesepakatan Lengkap tidak diubah: perubahan
 * dicatat sebagai kesepakatan baru yang merujuk yang lama. Setiap baris jadwal memakai program dari katalog dan
 * kelompok Final, dan rentang sesinya wajib di dalam jam sekolah (D9: ditolak, bukan peringatan).
 */
class ScheduleAgreements
{
    private const BLANKO_DIR = 'blanko';

    private const FIELDS = ['starts_on', 'ends_on', 'agreed_on', 'school_representative', 'edukom_representative', 'note'];

    /**
     * @param  array<string, mixed>  $data  academic_year, semester, kolom blangko (boleh kosong), rows, note
     */
    public static function create(School $school, array $data, ?UploadedFile $blanko = null): ScheduleAgreement
    {
        return DB::transaction(function () use ($school, $data, $blanko) {
            Schools::assertActive($school);

            $agreement = new ScheduleAgreement([
                'school_id' => $school->id,
                'academic_year' => $data['academic_year'],
                'semester' => Semester::from($data['semester']),
                'created_by' => auth()->id(),
            ]);

            return self::save($agreement, $school, $data, $blanko, null);
        });
    }

    /**
     * Lengkapi atau ubah kesepakatan Belum Lengkap. Kunci yang tidak dikirim tidak berubah; `rows` yang dikirim
     * mengganti seluruh baris.
     *
     * @param  array<string, mixed>  $data
     */
    public static function update(ScheduleAgreement $agreement, array $data, ?UploadedFile $blanko = null): ScheduleAgreement
    {
        return DB::transaction(function () use ($agreement, $data, $blanko) {
            $agreement = self::lock($agreement);
            Schools::assertActive($agreement->school);
            self::assertLatest($agreement);

            if ($agreement->isComplete()) {
                throw ApiException::conflict(
                    'Kesepakatan sudah Lengkap. Catat perubahan sebagai versi baru.',
                    [],
                    'AGREEMENT_COMPLETE',
                );
            }

            $before = self::snapshot($agreement);

            return self::save($agreement, $agreement->school, $data, $blanko, $before);
        });
    }

    /**
     * Versi baru dari kesepakatan Lengkap yang terbaru (AC-AD-06.9). Isi yang tidak dikirim disalin dari versi
     * lama, termasuk berkas blangko dan baris jadwal.
     *
     * @param  array<string, mixed>  $data
     */
    public static function revise(ScheduleAgreement $old, array $data, ?UploadedFile $blanko = null): ScheduleAgreement
    {
        return DB::transaction(function () use ($old, $data, $blanko) {
            $old = self::lock($old);
            Schools::assertActive($old->school);
            self::assertLatest($old);

            if (! $old->isComplete()) {
                throw ApiException::conflict(
                    'Kesepakatan masih Belum Lengkap. Lengkapi langsung tanpa membuat versi baru.',
                    [],
                    'AGREEMENT_INCOMPLETE',
                );
            }

            // Jadwal Siap Terbit/Terbit tidak berubah karena kesepakatan diubah (D13); perubahan per Pertemuan lewat
            // penjadwalan ulang atau pembatalan (AD-09). Jadwal Draf ikut pindah ke versi baru.
            $schedule = Schedule::query()->where('schedule_agreement_id', $old->id)->lockForUpdate()->first();

            if ($schedule !== null && ! $schedule->isDraft()) {
                throw ApiException::conflict(
                    'Jadwal dari kesepakatan ini sudah '.$schedule->status->label().', jadi kesepakatan tidak dapat diubah. Ubah Pertemuan tertentu lewat penjadwalan ulang atau pembatalan.',
                    [],
                    'AGREEMENT_SCHEDULED',
                );
            }

            $agreement = new ScheduleAgreement([
                'school_id' => $old->school_id,
                'academic_year' => $old->academic_year,
                'semester' => $old->semester,
                'supersedes_id' => $old->id,
                'created_by' => auth()->id(),
                ...$old->only([...self::FIELDS, 'blanko_path', 'blanko_name']),
            ]);
            $agreement->setRelation('school', $old->school);

            $data['rows'] ??= $old->rows->map(fn (ScheduleAgreementRow $r) => [
                'program_id' => $r->program_id,
                'learning_group_id' => $r->learning_group_id,
                'weekday' => $r->weekday->value,
                'starts_at' => $r->starts_at,
            ])->all();

            $agreement = self::save($agreement, $old->school, $data, $blanko, self::snapshot($old));

            if ($schedule !== null) {
                Schedules::moveToAgreement($schedule, $agreement);
            }

            return $agreement;
        });
    }

    /**
     * Status dan data yang kosong, untuk tampilan.
     *
     * @return array{status: string, label: string, tone: string, missing: list<string>}
     */
    public static function statusOf(ScheduleAgreement $agreement): array
    {
        $status = $agreement->status();

        return [
            'status' => $status->value,
            'label' => $status->label(),
            'tone' => $status->tone(),
            'missing' => $agreement->missingFields(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $before  isi sebelum perubahan (null = kesepakatan baru)
     */
    private static function save(ScheduleAgreement $agreement, School $school, array $data, ?UploadedFile $blanko, ?array $before): ScheduleAgreement
    {
        $cooperation = self::cooperationFor($school, $agreement->academic_year);

        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $agreement->{$field} = is_string($data[$field]) ? (trim($data[$field]) ?: null) : $data[$field];
            }
        }

        // Kesepakatan berlaku per semester (D12). Tanggal akhir pelaksanaan yang kosong diisi akhir semester, atau
        // akhir kerja sama bila lebih dulu (AC-AD-06.4).
        [$semesterStart, $semesterEnd] = $agreement->semester->bounds($agreement->academic_year);
        $agreement->ends_on ??= $cooperation->end_date->lt($semesterEnd) ? $cooperation->end_date : $semesterEnd;

        foreach (['starts_on' => 'mulai', 'ends_on' => 'akhir'] as $field => $label) {
            $date = $agreement->{$field};

            if ($date !== null && ($date->lt($semesterStart) || $date->gt($semesterEnd))) {
                $message = 'Tanggal pelaksanaan harus di dalam semester '.$agreement->semester->label().' '.$agreement->academic_year
                    .' ('.$semesterStart->locale('id')->translatedFormat('j M Y').' sampai '.$semesterEnd->locale('id')->translatedFormat('j M Y').').';

                throw ApiException::validation($message, [$field => ["Tanggal {$label} pelaksanaan di luar semester."]]);
            }
        }

        if ($agreement->starts_on !== null && $agreement->ends_on->lt($agreement->starts_on)) {
            throw ApiException::validation('Tanggal akhir pelaksanaan tidak boleh sebelum tanggal mulai.', [
                'ends_on' => ['Tanggal akhir pelaksanaan tidak boleh sebelum tanggal mulai.'],
            ]);
        }

        $rows = array_key_exists('rows', $data) ? self::validatedRows($agreement, $school, $data['rows']) : null;

        if ($blanko !== null) {
            $path = $blanko->store(self::BLANKO_DIR);

            if ($path === false) {
                throw ApiException::conflict('Berkas blangko gagal disimpan.');
            }

            // Berkas sudah tersimpan sebelum transaksi selesai: hapus kembali bila transaksi batal.
            DB::afterRollBack(fn () => Storage::delete($path));
            $agreement->blanko_path = $path;
            $agreement->blanko_name = $blanko->getClientOriginalName();
        }

        $agreement->save();

        if ($rows !== null) {
            $agreement->rows()->delete();
            $agreement->rows()->createMany($rows);
        }

        $agreement->load(['rows.program', 'rows.group', 'school']);
        $after = self::snapshot($agreement);

        $action = match (true) {
            $before === null => 'schedule_agreement.created',
            $agreement->supersedes_id !== null && $agreement->wasRecentlyCreated => 'schedule_agreement.revised',
            default => 'schedule_agreement.updated',
        };

        if ($before !== $after) {
            Audit::record($action, self::subject($agreement), $before, $after, $agreement->note);
        }

        return $agreement;
    }

    /**
     * Kerja sama tahun ajaran yang sama wajib ada (AC-AD-06.5). Bila ada lebih dari satu, yang berakhir paling akhir.
     */
    private static function cooperationFor(School $school, string $academicYear): SchoolCooperation
    {
        $cooperation = SchoolCooperation::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->orderByDesc('end_date')
            ->first(['id', 'end_date']);

        if ($cooperation === null) {
            throw ApiException::validation(
                "Sekolah belum memiliki catatan kerja sama tahun ajaran {$academicYear}. Catat kerja sama di Sekolah Mitra terlebih dahulu.",
                ['academic_year' => ['Tahun ajaran ini belum memiliki catatan kerja sama.']],
            );
        }

        return $cooperation;
    }

    /**
     * Baris jadwal: program aktif dari katalog, kelompok Final sekolah dan tahun ajaran yang sama, tingkat kelas
     * anggota di dalam sasaran program, dan rentang sesi di dalam jam sekolah hari itu (AC-AD-06.6, 06.7).
     *
     * @param  list<array{program_id: int, learning_group_id: int, weekday: int, starts_at: string}>  $input
     * @return list<array{program_id: int, learning_group_id: int, weekday: int, starts_at: string}>
     */
    private static function validatedRows(ScheduleAgreement $agreement, School $school, array $input): array
    {
        if ($input === []) {
            return [];
        }

        $programs = Program::query()->whereIn('id', array_column($input, 'program_id'))->get()->keyBy('id');
        $groups = LearningGroup::query()
            ->whereIn('id', array_column($input, 'learning_group_id'))
            ->with(['division:id,school_id,academic_year,grade,status', 'division.classes:id,name,grade'])
            ->get()
            ->keyBy('id');

        $hours = SchoolCalendar::hours($school, $agreement->academic_year, $agreement->semester);
        $duration = SchoolCalendar::sessionMinutes($agreement->starts_on ?? $agreement->agreed_on ?? CarbonImmutable::today());

        if ($duration === null) {
            throw ApiException::conflict(
                'Durasi sesi belum dikonfigurasi Owner, jadi baris jadwal belum dapat diperiksa terhadap jam sekolah.',
                [],
                'SESSION_DURATION_NOT_CONFIGURED',
            );
        }

        $rows = [];
        $errors = [];

        foreach (array_values($input) as $i => $row) {
            $program = $programs->get((int) $row['program_id']);
            $group = $groups->get((int) $row['learning_group_id']);
            $weekday = (int) $row['weekday'];
            $start = ClockTime::toMinutes($row['starts_at']);

            if ($program === null || ! $program->is_active) {
                $errors["rows.{$i}.program_id"][] = 'Pilih program aktif dari katalog.';
            }

            $division = $group?->division;

            if ($division === null || $division->school_id !== $school->id || $division->academic_year !== $agreement->academic_year) {
                $errors["rows.{$i}.learning_group_id"][] = 'Pilih kelompok milik sekolah dan tahun ajaran ini.';
            } elseif ($division->status !== GroupDivisionStatus::Final) {
                $errors["rows.{$i}.learning_group_id"][] = "{$group->name} masih Draf. Tetapkan pembagian kelompok Final terlebih dahulu.";
            } elseif ($program !== null) {
                $grades = $division->classes->pluck('grade')->push($division->grade)->map(fn ($g) => (int) $g)->unique();
                $outside = $grades->reject(fn (int $g) => $program->coversGrade($g));

                if ($outside->isNotEmpty()) {
                    $errors["rows.{$i}.learning_group_id"][] = "{$group->name} memuat siswa kelas {$outside->sort()->join(', ')}, di luar sasaran {$program->code} ({$program->gradeLabel()}).";
                }
            }

            $check = SchoolCalendar::checkSessionWithinHours($hours, $weekday, $start, $duration);
            $dayLabel = Weekday::from($weekday)->label();

            if ($check === SchoolCalendar::UNCHECKED) {
                $errors["rows.{$i}.weekday"][] = "Jam sekolah hari {$dayLabel} belum dicatat. Catat di tab Jam Sekolah terlebih dahulu.";
            } elseif ($check === SchoolCalendar::OUTSIDE) {
                $errors["rows.{$i}.starts_at"][] = 'Sesi '.ClockTime::format($start).'–'.ClockTime::format($start + $duration)." di luar jam sekolah hari {$dayLabel}.";
            }

            $key = "{$row['learning_group_id']}@{$weekday}@{$start}";

            if (isset($rows[$key])) {
                $errors["rows.{$i}.starts_at"][] = 'Baris ini sama dengan baris lain (kelompok, hari, dan jam).';
            }

            $rows[$key] = [
                'program_id' => (int) $row['program_id'],
                'learning_group_id' => (int) $row['learning_group_id'],
                'weekday' => $weekday,
                'starts_at' => ClockTime::toStorage($row['starts_at']),
            ];
        }

        if ($errors !== []) {
            throw ApiException::validation(collect($errors)->flatten()->first(), $errors);
        }

        return array_values($rows);
    }

    private static function lock(ScheduleAgreement $agreement): ScheduleAgreement
    {
        return $agreement->newQuery()->lockForUpdate()->with(['school', 'rows.program', 'rows.group'])->findOrFail($agreement->id);
    }

    private static function assertLatest(ScheduleAgreement $agreement): void
    {
        if ($agreement->supersededBy()->exists()) {
            throw ApiException::conflict(
                'Kesepakatan ini sudah diganti versi baru. Ubah kesepakatan yang terbaru.',
                [],
                'AGREEMENT_SUPERSEDED',
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(ScheduleAgreement $agreement): array
    {
        return [
            'period' => $agreement->periodLabel(),
            'starts_on' => $agreement->starts_on?->toDateString(),
            'ends_on' => $agreement->ends_on?->toDateString(),
            'agreed_on' => $agreement->agreed_on?->toDateString(),
            'school_representative' => $agreement->school_representative,
            'edukom_representative' => $agreement->edukom_representative,
            'blanko' => $agreement->blanko_name,
            'rows' => $agreement->rows->map(fn (ScheduleAgreementRow $r) => $r->program->code.' · '.$r->group->name.' · '.$r->label())->all(),
            'status' => $agreement->status()->label(),
        ];
    }

    /**
     * Riwayat kesepakatan dicatat dengan subjek sekolahnya (pola kelas dan formulir).
     *
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(ScheduleAgreement $agreement): array
    {
        return [
            'type' => (new School)->getMorphClass(),
            'id' => $agreement->school_id,
            'label' => $agreement->school->name.' — kesepakatan jadwal '.$agreement->periodLabel(),
        ];
    }
}
