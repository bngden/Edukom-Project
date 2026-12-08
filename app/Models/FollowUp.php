<?php

namespace App\Models;

use App\Enums\FollowUpCause;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Butir Daftar Tindak Lanjut (AD-15). Dibuat dan diselesaikan lewat App\Domain\FollowUp\FollowUps.
 */
class FollowUp extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => FollowUpType::class,
            'cause' => FollowUpCause::class,
            'status' => FollowUpStatus::class,
            'meeting_date' => 'immutable_date',
            'raised_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
            'resolved_automatically' => 'boolean',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === FollowUpStatus::Open;
    }

    /**
     * Mendesak: Perlu Ditinjau yang masih Terbuka dan Pertemuannya dalam $urgentDays hari ke depan.
     */
    public function isUrgent(?int $urgentDays): bool
    {
        return $urgentDays !== null && $this->isOpen() && $this->type === FollowUpType::MeetingReview
            && $this->meeting_date !== null && $this->meeting_date->lte(today()->addDays($urgentDays));
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    /**
     * @return BelongsTo<Meeting, $this>
     */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    /**
     * @return BelongsTo<LearningGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'learning_group_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
