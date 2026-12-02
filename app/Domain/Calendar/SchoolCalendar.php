<?php

namespace App\Domain\Calendar;

use App\Domain\Policy\PolicyParameters;
use App\Enums\Semester;
use App\Models\EnrollmentForm;
use App\Models\NationalHoliday;
use App\Models\NonEffectiveDate;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolHour;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Bacaan kalender satu sekolah untuk AD-06 dan pemeriksaan jadwal AD-07 (AC-ADM-08.5 h).
 * Hanya membaca; tidak mengubah data.
 */
class SchoolCalendar
{
    /** Hasil pemeriksaan jam sekolah: di dalam, di luar, atau belum bisa diperiksa (AC-ADM-08.7). */
    public const WITHIN = 'within';

    public const OUTSIDE = 'outside';

    public const UNCHECKED = 'unchecked';

    /**
     * Durasi satu sesi dari parameter kebijakan (MNT-05: tidak di-hardcode). Null bila belum dikonfigurasi.
     */
    public static function sessionMinutes(?CarbonInterface $date = null): ?int
    {
        $value = app(PolicyParameters::class)->getOrNull('session_duration_minutes', $date);

        return $value === null ? null : (int) $value;
    }

    /**
     * Rentang jam sekolah per hari ISO untuk satu sekolah, tahun ajaran, dan semester.
     *
     * @return Collection<int, SchoolHour>
     */
    public static function hours(School $school, string $academicYear, Semester $semester): Collection
    {
        return SchoolHour::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->orderBy('weekday')
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * Apakah sesi yang mulai pada jam tertentu muat utuh di dalam salah satu rentang jam sekolah hari itu.
     * Sesi tidak boleh terpotong istirahat (AC-ADM-04.10c). Belum Diperiksa bila jam sekolah hari itu atau
     * durasi sesi belum tersedia (AC-ADM-08.7).
     *
     * @param  Collection<int, SchoolHour>  $hours  hasil hours() untuk semester yang sama
     */
    public static function checkSessionWithinHours(Collection $hours, int $weekday, int $startMinutes, ?int $sessionMinutes): string
    {
        $ranges = $hours->filter(fn (SchoolHour $h) => $h->weekday->value === $weekday);

        if ($ranges->isEmpty() || $sessionMinutes === null) {
            return self::UNCHECKED;
        }

        $end = $startMinutes + $sessionMinutes;

        return $ranges->contains(fn (SchoolHour $h) => ClockTime::within($startMinutes, $end, $h->startMinutes(), $h->endMinutes()))
            ? self::WITHIN
            : self::OUTSIDE;
    }

    /**
     * Kelas yang ikut pada formulir sekolah yang berlaku untuk tahun ajaran ini (AC-ADM-07.1): formulir
     * dengan tanggal penerimaan terakhir yang tidak diperbaiki oleh formulir lain. Kosong bila belum ada.
     *
     * @return list<int>
     */
    public static function participatingClassIds(School $school, string $academicYear): array
    {
        $form = EnrollmentForm::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->whereNotIn('id', EnrollmentForm::query()
                ->where('school_id', $school->id)
                ->where('academic_year', $academicYear)
                ->whereNotNull('supersedes_id')
                ->select('supersedes_id'))
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->first(['id']);

        return $form === null ? [] : $form->classes()->pluck('school_classes.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Libur nasional dan tanggal tidak efektif sekolah dalam rentang tanggal, untuk tampilan kalender dan
     * pemeriksaan jadwal. Dibatasi rentang tanggal yang diminta.
     *
     * @return array{holidays: Collection<int, NationalHoliday>, non_effective: Collection<int, NonEffectiveDate>}
     */
    public static function between(School $school, CarbonInterface $from, CarbonInterface $to): array
    {
        return [
            'holidays' => NationalHoliday::query()
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->orderBy('date')
                ->get(),
            'non_effective' => NonEffectiveDate::query()
                ->where('school_id', $school->id)
                ->where('starts_on', '<=', $to->toDateString())
                ->where('ends_on', '>=', $from->toDateString())
                ->with('targets.schoolClass:id,name,grade')
                ->orderBy('starts_on')
                ->get(),
        ];
    }

    /**
     * Libur nasional atau tanggal tidak efektif yang mengenai satu sesi (AC-ADM-07.3, AC-ADM-08.5 h).
     *
     * @param  iterable<SchoolClass>  $classes
     * @return array{holiday: NationalHoliday|null, non_effective: list<NonEffectiveDate>}
     */
    public static function conflictsFor(School $school, CarbonInterface $date, iterable $classes, int $startMinutes, int $endMinutes): array
    {
        $day = $date->toDateString();

        return [
            'holiday' => NationalHoliday::query()->whereDate('date', $day)->first(),
            'non_effective' => NonEffectiveDate::query()
                ->where('school_id', $school->id)
                ->where('starts_on', '<=', $day)
                ->where('ends_on', '>=', $day)
                ->with('targets')
                ->get()
                ->filter(fn (NonEffectiveDate $d) => $d->affects($date, $classes, $startMinutes, $endMinutes))
                ->values()
                ->all(),
        ];
    }
}
