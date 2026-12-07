<?php

namespace App\Models;

use App\Domain\Calendar\ClockTime;
use App\Enums\Weekday;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris jadwal kesepakatan: satu program, satu kelompok Final, satu hari, satu jam mulai (AC-AD-06.6).
 * Jam selesai tidak disimpan (jam mulai + durasi sesi).
 */
class ScheduleAgreementRow extends Model
{
    public $timestamps = false;

    protected $fillable = ['schedule_agreement_id', 'program_id', 'learning_group_id', 'weekday', 'starts_at'];

    protected function casts(): array
    {
        return ['weekday' => Weekday::class];
    }

    /**
     * @return BelongsTo<ScheduleAgreement, $this>
     */
    public function agreement(): BelongsTo
    {
        return $this->belongsTo(ScheduleAgreement::class, 'schedule_agreement_id');
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<LearningGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'learning_group_id');
    }

    public function startMinutes(): int
    {
        return ClockTime::toMinutes($this->starts_at);
    }

    public function label(): string
    {
        return $this->weekday->label().' · '.ClockTime::format($this->starts_at);
    }
}
