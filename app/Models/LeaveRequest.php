<?php

namespace App\Models;

use App\Enums\LeaveKind;
use App\Enums\LeaveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveRequest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kind' => LeaveKind::class, 'status' => LeaveStatus::class, 'submitted_at' => 'immutable_datetime', 'decided_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * @return BelongsTo<LeaveRejectionReason, $this>
     */
    public function rejectionReason(): BelongsTo
    {
        return $this->belongsTo(LeaveRejectionReason::class, 'rejection_reason_id');
    }

    /**
     * @return HasMany<ReplacementCase, $this>
     */
    public function cases(): HasMany
    {
        return $this->hasMany(ReplacementCase::class);
    }
}
