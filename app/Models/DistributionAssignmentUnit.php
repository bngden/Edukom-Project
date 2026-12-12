<?php

namespace App\Models;

use App\Enums\DistributionUnitStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistributionAssignmentUnit extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => DistributionUnitStatus::class,
            'location_ok' => 'boolean',
            'scanned_at' => 'immutable_datetime',
            'not_found_at' => 'immutable_datetime',
            'lost_confirmed_at' => 'immutable_datetime',
            'removed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<DistributionAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(DistributionAssignment::class, 'distribution_assignment_id');
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
