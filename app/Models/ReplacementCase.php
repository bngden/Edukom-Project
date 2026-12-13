<?php

namespace App\Models;

use App\Enums\ReplacementCause;
use App\Enums\ReplacementKind;
use App\Enums\ReplacementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReplacementCase extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['cause' => ReplacementCause::class, 'status' => ReplacementStatus::class, 'replacement_kind' => ReplacementKind::class, 'is_urgent' => 'boolean', 'is_direct' => 'boolean', 'is_correction' => 'boolean', 'decided_at' => 'immutable_datetime', 'reminded_at' => 'immutable_datetime', 'escalated_at' => 'immutable_datetime', 'escalated_auto' => 'boolean', 'owner_decided_at' => 'immutable_datetime', 'outcome_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<Meeting, $this>
     */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function originalTutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'original_tutor_id');
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'candidate_tutor_id');
    }

    /**
     * @return BelongsTo<LeaveRequest, $this>
     */
    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(LeaveRequest::class);
    }

    /**
     * @return BelongsTo<LeaveRejectionReason, $this>
     */
    public function rejectionReason(): BelongsTo
    {
        return $this->belongsTo(LeaveRejectionReason::class, 'rejection_reason_id');
    }

    /**
     * @return HasMany<SubstituteRequestItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SubstituteRequestItem::class);
    }
}
