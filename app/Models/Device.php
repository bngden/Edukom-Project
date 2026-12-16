<?php

namespace App\Models;

use App\Enums\DeviceCondition;
use App\Enums\DeviceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Perangkat inventaris (AD-30). Tidak dihapus; yang tidak dipakai lagi berstatus Nonaktif.
 */
class Device extends Model
{
    protected $fillable = ['device_type_id', 'brand', 'model_name', 'serial_number', 'acquired_on', 'condition', 'school_id', 'notes'];

    protected function casts(): array
    {
        return [
            'acquired_on' => 'immutable_date',
            'condition' => DeviceCondition::class,
            'status' => DeviceStatus::class,
            'deactivated_at' => 'immutable_datetime',
            'arrived_at_office_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<DeviceReferenceItem, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(DeviceReferenceItem::class, 'device_type_id');
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function locationLabel(): string
    {
        return $this->school_id === null ? 'Kantor Edukom' : ($this->school?->name ?? 'Sekolah');
    }
}
