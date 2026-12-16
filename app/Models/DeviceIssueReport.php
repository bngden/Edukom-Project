<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use App\Enums\IssueReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Laporan kendala perangkat (AD-33). Tidak dihapus; keputusan Admin mengubah status.
 */
class DeviceIssueReport extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => IssueReportStatus::class,
            'previous_device_status' => DeviceStatus::class,
            'reported_at' => 'immutable_datetime',
            'verified_at' => 'immutable_datetime',
            'client_created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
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
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * @return BelongsTo<DeviceReferenceItem, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(DeviceReferenceItem::class, 'category_id');
    }

    /**
     * @return HasOne<RepairTicket, $this>
     */
    public function ticket(): HasOne
    {
        return $this->hasOne(RepairTicket::class);
    }

    /**
     * @return HasMany<DeviceIssueReportEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(DeviceIssueReportEvent::class)->orderBy('id');
    }

    /**
     * @return HasMany<DistributionAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(DistributionAssignment::class, 'source_issue_id');
    }
}
