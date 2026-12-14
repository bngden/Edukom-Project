<?php

namespace App\Models;

use App\Enums\ProcurementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengajuan pengadaan aset ke Owner (AD-29). Tidak dihapus; yang dibatalkan berstatus Dibatalkan.
 */
class ProcurementRequest extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ProcurementStatus::class,
            'submitted_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
            'reminded_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<ProcurementRequestItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProcurementRequestItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<ProcurementRequestAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ProcurementRequestAttachment::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<ProcurementRequest, $this>
     */
    public function copiedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'copied_from_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isOpen(): bool
    {
        return $this->status === ProcurementStatus::Submitted;
    }
}
