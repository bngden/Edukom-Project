<?php

namespace App\Models;

use App\Domain\Calendar\ClockTime;
use App\Enums\Semester;
use App\Enums\Weekday;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu rentang jam sekolah pada satu hari, per sekolah per semester (AC-ADM-07.2).
 */
class SchoolHour extends Model
{
    protected $table = 'school_hours';

    protected $fillable = ['school_id', 'academic_year', 'semester', 'weekday', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['semester' => Semester::class, 'weekday' => Weekday::class];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function startMinutes(): int
    {
        return ClockTime::toMinutes($this->starts_at);
    }

    public function endMinutes(): int
    {
        return ClockTime::toMinutes($this->ends_at);
    }

    public function label(): string
    {
        return ClockTime::format($this->starts_at).'–'.ClockTime::format($this->ends_at);
    }
}
