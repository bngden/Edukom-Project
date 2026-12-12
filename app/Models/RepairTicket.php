<?php

namespace App\Models;

use App\Enums\RepairTicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairTicket extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => RepairTicketStatus::class, 'proposed_at' => 'immutable_datetime', 'decided_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<DeviceIssueReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(DeviceIssueReport::class, 'device_issue_report_id');
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
