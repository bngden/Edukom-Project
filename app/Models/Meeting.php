<?php

namespace App\Models;

use App\Domain\Calendar\ClockTime;
use App\Enums\MeetingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pertemuan (id_pertemuan) hasil draf jadwal (ADM-08).
 */
class Meeting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'status' => MeetingStatus::class,
            'published_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<ScheduleDraft, $this>
     */
    public function draft(): BelongsTo
    {
        return $this->belongsTo(ScheduleDraft::class, 'schedule_draft_id');
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<LearningGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'learning_group_id');
    }

    /**
     * @return BelongsTo<ProgramAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProgramAssignment::class, 'program_assignment_id');
    }

    /**
     * @return HasMany<MeetingTutor, $this>
     */
    public function tutors(): HasMany
    {
        return $this->hasMany(MeetingTutor::class)->orderBy('position');
    }

    public function startMinutes(): int
    {
        return ClockTime::toMinutes($this->starts_at);
    }

    public function endMinutes(): int
    {
        return ClockTime::toMinutes($this->ends_at);
    }

    public function timeLabel(): string
    {
        return ClockTime::format($this->starts_at).'–'.ClockTime::format($this->ends_at);
    }
}
