<?php

namespace App\Models;

use App\Enums\DistributionKind;
use App\Enums\DistributionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penugasan distribusi perangkat kepada Kurir (AD-31). Tidak dihapus; yang batal berstatus Dibatalkan.
 */
class DistributionAssignment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'kind' => DistributionKind::class,
            'status' => DistributionStatus::class,
            'scheduled_at' => 'immutable_datetime',
            'window_starts_at' => 'immutable_datetime',
            'window_ends_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'schedule_changed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    /**
     * @return BelongsToMany<Meeting, $this>
     */
    public function meetings(): BelongsToMany
    {
        return $this->belongsToMany(Meeting::class, 'distribution_assignment_meetings')->orderBy('date')->orderBy('starts_at');
    }

    /**
     * @return HasMany<DistributionAssignmentUnit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(DistributionAssignmentUnit::class)->orderBy('id');
    }
}
