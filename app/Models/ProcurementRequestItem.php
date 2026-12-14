<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcurementRequestItem extends Model
{
    protected $fillable = ['device_type_id', 'quantity', 'reason'];

    protected function casts(): array
    {
        return ['estimated_budget' => 'integer'];
    }

    /**
     * Perangkat yang diterima atas item ini (AC-OW-09.5).
     *
     * @return HasMany<Device, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class, 'procurement_request_item_id');
    }

    /**
     * @return BelongsTo<ProcurementRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(ProcurementRequest::class, 'procurement_request_id');
    }

    /**
     * @return BelongsTo<DeviceReferenceItem, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(DeviceReferenceItem::class, 'device_type_id');
    }
}
