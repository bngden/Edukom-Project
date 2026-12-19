<?php

namespace App\Models;

use App\Enums\RepairTicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairTicket extends Model
{
    protected $guarded = ['id'];

    /** `active_device_id` selalu mengikuti status: terisi selama tiket aktif, kosong setelah ditutup (satu tiket aktif per perangkat). */
    protected static function booted(): void
    {
        static::saving(function (self $ticket) {
            $ticket->active_device_id = in_array($ticket->status, [RepairTicketStatus::Open, RepairTicketStatus::InProgress, RepairTicketStatus::UnrepairableProposed], true) ? $ticket->device_id : null;
        });
    }

    protected function casts(): array
    {
        return ['status' => RepairTicketStatus::class, 'proposed_at' => 'immutable_datetime', 'decided_at' => 'immutable_datetime',
            'arrived_at_office_at' => 'immutable_datetime', 'started_at' => 'immutable_date', 'finished_at' => 'immutable_date', 'cost' => 'integer', 'closed_at' => 'immutable_datetime', 'handling_days' => 'integer'];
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

    /**
     * @return HasMany<RepairTicketAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(RepairTicketAction::class)->orderBy('performed_on')->orderBy('id');
    }

    /**
     * @return HasMany<RepairTicketPart, $this>
     */
    public function parts(): HasMany
    {
        return $this->hasMany(RepairTicketPart::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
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
