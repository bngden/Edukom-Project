<?php

namespace App\Domain\Calendar;

use App\Domain\Audit\Audit;
use App\Domain\School\Schools;
use App\Enums\Semester;
use App\Exceptions\ApiException;
use App\Models\ScheduleAgreement;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kesepakatan jadwal dengan sekolah (AC-AD-06.1, 06.2 / AC-ADM-07.1). Kesepakatan tidak pernah diubah atau
 * dihapus: perubahan hari, jam, atau kelas dicatat sebagai kesepakatan baru yang merujuk yang lama.
 */
class ScheduleAgreements
{
    /**
     * @param  array{academic_year: string, semester: string, agreed_on: string, school_representative: string, edukom_representative: string, slots: list<array{weekday: int, starts_at: string}>, class_ids: list<int>, note?: string|null}  $data
     * @return array{agreement: ScheduleAgreement, warnings: list<string>}
     */
    public static function create(School $school, array $data): array
    {
        return DB::transaction(fn () => self::store($school, $data, null));
    }

    /**
     * Revisi: kesepakatan baru yang menggantikan kesepakatan terbaru. Kesepakatan yang sudah diganti
     * tidak dapat direvisi lagi agar riwayatnya tetap satu rantai.
     *
     * @param  array{agreed_on: string, school_representative: string, edukom_representative: string, slots: list<array{weekday: int, starts_at: string}>, class_ids: list<int>, note?: string|null}  $data
     * @return array{agreement: ScheduleAgreement, warnings: list<string>}
     */
    public static function revise(ScheduleAgreement $old, array $data): array
    {
        return DB::transaction(function () use ($old, $data) {
            $old = $old->newQuery()->lockForUpdate()->with('school')->findOrFail($old->id);

            if ($old->supersededBy()->exists()) {
                throw ApiException::conflict(
                    'Kesepakatan ini sudah diganti. Revisi kesepakatan yang terbaru.',
                    [],
                    'AGREEMENT_SUPERSEDED',
                );
            }

            return self::store($old->school, [
                ...$data,
                'academic_year' => $old->academic_year,
                'semester' => $old->semester->value,
            ], $old);
        });
    }

    /**
     * Peringatan (bukan penolakan) bila jam mulai di luar jam sekolah atau jam sekolah belum dicatat
     * (AC-ADM-08.7: belum diperiksa tidak memblokir). Dipakai juga oleh tampilan.
     *
     * @return list<string>
     */
    public static function warningsFor(ScheduleAgreement $agreement): array
    {
        $agreement->loadMissing(['slots', 'school']);
        $hours = SchoolCalendar::hours($agreement->school, $agreement->academic_year, $agreement->semester);
        $duration = SchoolCalendar::sessionMinutes($agreement->agreed_on);
        $warnings = [];

        if ($duration === null) {
            $warnings[] = 'Durasi sesi belum dikonfigurasi Owner, jadi jam belum dapat diperiksa terhadap jam sekolah.';
        }

        foreach ($agreement->slots as $slot) {
            $result = SchoolCalendar::checkSessionWithinHours($hours, $slot->weekday->value, $slot->startMinutes(), $duration);

            if ($result === SchoolCalendar::OUTSIDE) {
                $end = ClockTime::format($slot->startMinutes() + $duration);
                $warnings[] = "{$slot->label()}–{$end} tidak muat dalam satu rentang jam sekolah hari {$slot->weekday->label()}.";
            } elseif ($result === SchoolCalendar::UNCHECKED && $duration !== null) {
                $warnings[] = "Jam sekolah hari {$slot->weekday->label()} belum dicatat, jadi {$slot->label()} belum diperiksa.";
            }
        }

        return $warnings;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{agreement: ScheduleAgreement, warnings: list<string>}
     */
    private static function store(School $school, array $data, ?ScheduleAgreement $supersedes): array
    {
        Schools::assertActive($school);

        $slots = self::normalizeSlots($data['slots']);
        $classes = self::resolveClasses($school, $data['academic_year'], $data['class_ids']);

        $agreement = ScheduleAgreement::query()->create([
            'school_id' => $school->id,
            'academic_year' => $data['academic_year'],
            'semester' => Semester::from($data['semester']),
            'agreed_on' => $data['agreed_on'],
            'school_representative' => trim($data['school_representative']),
            'edukom_representative' => trim($data['edukom_representative']),
            'supersedes_id' => $supersedes?->id,
            'note' => $data['note'] ?? null,
            'created_by' => auth()->id(),
        ]);

        $agreement->slots()->createMany($slots);
        $agreement->classes()->sync($classes->modelKeys());
        $agreement->load(['slots', 'classes', 'school']);

        $after = self::snapshot($agreement);

        Audit::record(
            $supersedes === null ? 'schedule_agreement.created' : 'schedule_agreement.revised',
            self::subject($agreement),
            $supersedes === null ? null : self::snapshot($supersedes->load(['slots', 'classes'])),
            $after,
            $data['note'] ?? null,
        );

        return ['agreement' => $agreement, 'warnings' => self::warningsFor($agreement)];
    }

    /**
     * Hari unik + jam mulai valid; pasangan hari dan jam yang sama hanya sekali.
     *
     * @param  list<array{weekday: int, starts_at: string}>  $slots
     * @return list<array{weekday: int, starts_at: string}>
     */
    private static function normalizeSlots(array $slots): array
    {
        $rows = [];

        foreach ($slots as $slot) {
            $key = $slot['weekday'].'@'.ClockTime::toMinutes($slot['starts_at']);
            $rows[$key] = ['weekday' => (int) $slot['weekday'], 'starts_at' => ClockTime::toStorage($slot['starts_at'])];
        }

        ksort($rows);

        return array_values($rows);
    }

    /**
     * Kelas wajib milik sekolah dan tahun ajaran ini, dan termasuk kelas yang ikut pada formulir sekolah
     * (AC-AD-06.1).
     *
     * @param  list<int>  $classIds
     * @return Collection<int, SchoolClass>
     */
    private static function resolveClasses(School $school, string $academicYear, array $classIds): Collection
    {
        $classes = SchoolClass::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->whereIn('id', $classIds)
            ->get(['id', 'name', 'grade']);

        if ($classes->count() !== count(array_unique($classIds))) {
            throw ApiException::validation('Ada kelas yang tidak terdaftar pada sekolah dan tahun ajaran ini.', [
                'class_ids' => ['Pilih kelas milik sekolah dan tahun ajaran yang sama.'],
            ]);
        }

        $participating = SchoolCalendar::participatingClassIds($school, $academicYear);
        $outside = $classes->reject(fn (SchoolClass $c) => in_array($c->id, $participating, true));

        if ($outside->isNotEmpty()) {
            throw ApiException::validation(
                $participating === []
                    ? "Belum ada formulir sekolah untuk tahun ajaran {$academicYear}. Catat formulir di Peserta & Kelas terlebih dahulu."
                    : 'Kelas '.$outside->pluck('name')->join(', ').' tidak termasuk kelas yang ikut pada formulir sekolah.',
                ['class_ids' => ['Kelas yang dijadwalkan harus termasuk kelas yang ikut pada formulir sekolah.']],
            );
        }

        return $classes;
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(ScheduleAgreement $agreement): array
    {
        return [
            'period' => $agreement->periodLabel(),
            'agreed_on' => $agreement->agreed_on->toDateString(),
            'school_representative' => $agreement->school_representative,
            'edukom_representative' => $agreement->edukom_representative,
            'slots' => $agreement->slots->map->label()->all(),
            'classes' => $agreement->classes->pluck('name')->all(),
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
