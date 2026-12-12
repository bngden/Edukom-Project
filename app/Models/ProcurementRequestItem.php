<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementRequestItem extends Model
{
    protected $fillable = ['device_type_id', 'quantity', 'reason'];

    /**
     * @return BelongsTo<DeviceReferenceItem, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(DeviceReferenceItem::class, 'device_type_id');
    }
}
