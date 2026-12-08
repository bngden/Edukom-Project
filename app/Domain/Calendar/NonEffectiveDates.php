<?php

namespace App\Domain\Calendar;

use App\Domain\Audit\Audit;
use App\Domain\FollowUp\FollowUps;
use App\Domain\School\Schools;
use App\Enums\FollowUpCause;
use App\Enums\NonEffectiveScope;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\NonEffectiveDate;
use App\Models\School;
use App\Models\SchoolClass;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Tanggal tidak efektif per sekolah (AC-AD-06 / AC-ADM-07.3). Boleh diubah dan dihapus untuk memperbaiki
 * salah input; setiap perubahan tercatat di riwayat sekolah. Penanda Perlu Ditinjau atas Pertemuan
 * terdampak (AC-ADM-07.4) ditambahkan bersama tabel Pertemuan pada TA2.3.
 */
class NonEffectiveDates
{
    /**
     * @param  array{starts_on: string, ends_on: string, description: string, source: string, scope: string, grades?: list<int>, class_ids?: list<int>, all_day: bool, starts_at?: string|null, ends_at?: string|null}  $data
     */
    public static function create(School $school, array $data): NonEffectiveDate
    {
        return DB::transaction(function () use ($school, $data) {
            Schools::assertActive($school);

            $date = new NonEffectiveDate(['school_id' => $school->id, 'created_by' => auth()->id()]);
            self::fill($date, $school, $data);

            Audit::record('non_effective_date.created', self::subject($date, $school), null, self::snapshot($date));
            self::review($date, [[$date->starts_on, $date->ends_on]]);

            return $date;
        });
    }

    /**
     * @param  array<string, mixed>  $data  set lengkap seperti create()
     */
    public static function update(NonEffectiveDate $date, array $data): NonEffectiveDate
    {
        return DB::transaction(function () use ($date, $data) {
            $date = $date->newQuery()->lockForUpdate()->with(['school', 'targets.schoolClass'])->findOrFail($date->id);
            $before = self::snapshot($date);
            $oldRange = [$date->starts_on, $date->ends_on];

            self::fill($date, $date->school, $data);
            self::review($date, [$oldRange, [$date->starts_on, $date->ends_on]]);

            Audit::record('non_effective_date.updated', self::subject($date, $date->school), $before, self::snapshot($date));

            return $date;
        });
    }

    public static function delete(NonEffectiveDate $date): void
    {
        DB::transaction(function () use ($date) {
            $date->loadMissing(['school', 'targets.schoolClass']);
            Audit::record('non_effective_date.deleted', self::subject($date, $date->school), self::snapshot($date), null);
            $date->delete();
            self::review($date, [[$date->starts_on, $date->ends_on]]);
        });
    }

    /**
     * Pertemuan Terbit sekolah ini dalam rentang lama dan baru diperiksa ulang (AC-AD-06.10).
     *
     * @param  list<array{0: CarbonInterface, 1: CarbonInterface}>  $ranges
     */
    private static function review(NonEffectiveDate $date, array $ranges): void
    {
        FollowUps::reviewMeetings(
            Meeting::query()->where('school_id', $date->school_id)->where(function ($q) use ($ranges) {
                foreach ($ranges as [$from, $to]) {
                    $q->orWhereBetween('date', [$from->toDateString(), $to->toDateString()]);
                }
            }),
            FollowUpCause::Calendar,
            ['type' => 'non_effective_date', 'id' => $date->id, 'label' => 'Tanggal tidak efektif: '.$date->description],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function fill(NonEffectiveDate $date, School $school, array $data): void
    {
        $scope = NonEffectiveScope::from($data['scope']);
        [$startsAt, $endsAt] = self::timeRange($data);

        $date->fill([
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'description' => trim($data['description']),
            'source' => trim($data['source']),
            'scope' => $scope,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ])->save();

        $date->targets()->delete();
        $date->targets()->createMany(self::targets($school, $scope, $data));
        $date->load(['targets.schoolClass']);
    }

    /**
     * Sepanjang hari disimpan tanpa jam; jam tertentu wajib mulai dan selesai, selesai setelah mulai.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string|null, 1: string|null}
     */
    private static function timeRange(array $data): array
    {
        if ($data['all_day']) {
            return [null, null];
        }

        if (blank($data['starts_at'] ?? null) || blank($data['ends_at'] ?? null)) {
            throw ApiException::validation('Isi jam mulai dan jam selesai, atau pilih sepanjang hari.', [
                'starts_at' => ['Isi jam mulai dan jam selesai.'],
            ]);
        }

        if (ClockTime::toMinutes($data['ends_at']) <= ClockTime::toMinutes($data['starts_at'])) {
            throw ApiException::validation('Jam selesai harus setelah jam mulai.', [
                'ends_at' => ['Jam selesai harus setelah jam mulai.'],
            ]);
        }

        return [ClockTime::toStorage($data['starts_at']), ClockTime::toStorage($data['ends_at'])];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{grade?: int, school_class_id?: int}>
     */
    private static function targets(School $school, NonEffectiveScope $scope, array $data): array
    {
        return match ($scope) {
            NonEffectiveScope::WholeSchool => [],
            NonEffectiveScope::Grades => self::gradeTargets($data['grades'] ?? []),
            NonEffectiveScope::Classes => self::classTargets($school, $data['class_ids'] ?? []),
        };
    }

    /**
     * @param  list<int>  $grades
     * @return list<array{grade: int}>
     */
    private static function gradeTargets(array $grades): array
    {
        if ($grades === []) {
            throw ApiException::validation('Pilih minimal satu tingkat.', ['grades' => ['Pilih minimal satu tingkat.']]);
        }

        return array_map(fn ($g) => ['grade' => (int) $g], array_values(array_unique($grades)));
    }

    /**
     * @param  list<int>  $classIds
     * @return list<array{school_class_id: int}>
     */
    private static function classTargets(School $school, array $classIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $classIds)));

        if ($ids === []) {
            throw ApiException::validation('Pilih minimal satu kelas.', ['class_ids' => ['Pilih minimal satu kelas.']]);
        }

        $found = SchoolClass::query()->where('school_id', $school->id)->whereIn('id', $ids)->count();

        if ($found !== count($ids)) {
            throw ApiException::validation('Ada kelas yang bukan milik sekolah ini.', [
                'class_ids' => ['Pilih kelas milik sekolah ini.'],
            ]);
        }

        return array_map(fn ($id) => ['school_class_id' => $id], $ids);
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(NonEffectiveDate $date): array
    {
        return [
            'starts_on' => $date->starts_on->toDateString(),
            'ends_on' => $date->ends_on->toDateString(),
            'description' => $date->description,
            'source' => $date->source,
            'scope' => $date->scope->label(),
            'targets' => match ($date->scope) {
                NonEffectiveScope::WholeSchool => [],
                NonEffectiveScope::Grades => array_map(fn ($g) => 'Kelas '.$g, $date->grades()),
                NonEffectiveScope::Classes => $date->targets->map(fn ($t) => $t->schoolClass?->name)->filter()->values()->all(),
            },
            'time' => $date->timeLabel(),
        ];
    }

    /**
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(NonEffectiveDate $date, School $school): array
    {
        return [
            'type' => (new School)->getMorphClass(),
            'id' => $school->id,
            'label' => $school->name.' — tanggal tidak efektif '.$date->description,
        ];
    }
}
