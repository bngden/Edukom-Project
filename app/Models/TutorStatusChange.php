<?php

namespace App\Models;

use App\Enums\TutorInactiveReason;
use App\Enums\TutorStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu perubahan status keaktifan tentor (AC-ADM-05.4, 05.5). Append-only secara praktik:
 * riwayat tidak diubah, perubahan baru ditambahkan.
 */
class TutorStatusChange extends Model
{
    protected $fillable = ['tutor_id', 'status', 'effective_from', 'reason_code', 'reason_note', 'return_on', 'created_by'];

    protected function casts(): array
    {
        return [
            'status' => TutorStatus::class,
            'reason_code' => TutorInactiveReason::class,
            'effective_from' => 'immutable_date',
            'return_on' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Perubahan ini masih berlaku pada tanggal tersebut.
     *
     * Cuti berakhir sendiri sehari sebelum tanggal kembali; alasan lain tanpa akhir
     * (AC-ADM-05.4, 05.7).
     */
    public function appliesOn(CarbonInterface $date): bool
    {
        $day = $date->toImmutable()->startOfDay();

        if ($this->effective_from->gt($day)) {
            return false;
        }

        if ($this->status === TutorStatus::Inactive && $this->return_on !== null) {
            return $this->return_on->gt($day);
        }

        return true;
    }

    /**
     * Masa nonaktif berakhir (eksklusif), null bila tanpa akhir.
     */
    public function inactiveUntil(): ?CarbonInterface
    {
        return $this->status === TutorStatus::Inactive ? $this->return_on : null;
    }
}
