<?php

namespace App\Models;

use App\Enums\RepairTicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * @return HasMany<RepairTicketStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(RepairTicketStatusChange::class)->orderBy('created_at')->orderBy('id');
    }

    /** Mencatat perpindahan status pada riwayat tiket (TK-01). Dipanggil bersama perubahan statusnya. */
    public function recordChange(?RepairTicketStatus $from, RepairTicketStatus $to, ?string $note = null): void
    {
        $this->statusChanges()->create(['from_status' => $from?->value, 'to_status' => $to->value, 'actor_id' => auth()->id(), 'note' => $note, 'created_at' => now()]);
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
