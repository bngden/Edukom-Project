<?php

namespace App\Models;

use App\Domain\Calendar\ClockTime;
use App\Enums\NonEffectiveScope;
use Carbon\CarbonInterface;
use Database\Factories\NonEffectiveDateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tanggal tidak efektif per sekolah (AC-ADM-07.3): rentang tanggal, cakupan (seluruh sekolah, tingkat,
 * atau kelas), dan waktu (sepanjang hari bila jam kosong, atau rentang jam).
 */
class NonEffectiveDate extends Model
{
    /** @use HasFactory<NonEffectiveDateFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date', 'scope' => NonEffectiveScope::class];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return HasMany<NonEffectiveDateTarget, $this>
     */
    public function targets(): HasMany
    {
        return $this->hasMany(NonEffectiveDateTarget::class);
    }

    public function isAllDay(): bool
    {
        return $this->starts_at === null;
    }

    /**
     * Tingkat (grade) yang dicakup, untuk scope Tingkat tertentu.
     *
     * @return list<int>
     */
    public function grades(): array
    {
        return $this->targets->pluck('grade')->filter()->map(fn ($g) => (int) $g)->sort()->values()->all();
    }

    /**
     * Id kelas yang dicakup, untuk scope Kelas tertentu.
     *
     * @return list<int>
     */
    public function classIds(): array
    {
        return $this->targets->pluck('school_class_id')->filter()->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * Rumus AC-ADM-07.3: sebuah Pertemuan terkena bila tanggalnya di dalam rentang tanggal, salah satu
     * kelasnya termasuk cakupan, dan jamnya beririsan dengan rentang jam (sepanjang hari selalu kena).
     *
     * @param  iterable<SchoolClass>  $classes  kelas peserta Pertemuan (kelompok gabungan boleh lebih dari satu)
     */
    public function affects(CarbonInterface $date, iterable $classes, int $startMinutes, int $endMinutes): bool
    {
        $day = $date->toDateString();

        if ($day < $this->starts_on->toDateString() || $day > $this->ends_on->toDateString()) {
            return false;
        }

        if (! $this->coversAnyClass($classes)) {
            return false;
        }

        return $this->isAllDay()
            || ClockTime::overlaps($startMinutes, $endMinutes, ClockTime::toMinutes($this->starts_at), ClockTime::toMinutes($this->ends_at));
    }

    /**
     * @param  iterable<SchoolClass>  $classes
     */
    public function coversAnyClass(iterable $classes): bool
    {
        if ($this->scope === NonEffectiveScope::WholeSchool) {
            return true;
        }

        foreach ($classes as $class) {
            $covered = $this->scope === NonEffectiveScope::Grades
                ? in_array((int) $class->grade, $this->grades(), true)
                : in_array((int) $class->id, $this->classIds(), true);

            if ($covered) {
                return true;
            }
        }

        return false;
    }

    public function timeLabel(): string
    {
        return $this->isAllDay()
            ? 'Sepanjang hari'
            : ClockTime::format($this->starts_at).'–'.ClockTime::format($this->ends_at);
    }
}
