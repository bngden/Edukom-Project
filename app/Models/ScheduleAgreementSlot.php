<?php

namespace App\Models;

use App\Domain\Calendar\ClockTime;
use App\Enums\Weekday;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu hari dan jam mulai yang disepakati. Jam selesai tidak disimpan (jam mulai + durasi sesi).
 */
class ScheduleAgreementSlot extends Model
{
    public $timestamps = false;

    protected $fillable = ['schedule_agreement_id', 'weekday', 'starts_at'];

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

    public function startMinutes(): int
    {
        return ClockTime::toMinutes($this->starts_at);
    }

    public function label(): string
    {
        return $this->weekday->label().' · '.ClockTime::format($this->starts_at);
    }
}
