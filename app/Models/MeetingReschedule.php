<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat penjadwalan ulang satu Pertemuan: tanggal dan jam lama, tanggal dan jam baru (AC-AD-09.1).
 */
class MeetingReschedule extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'old_date' => 'immutable_date',
            'new_date' => 'immutable_date',
            'rescheduled_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Meeting, $this>
     */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function rescheduler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rescheduled_by');
    }
}
