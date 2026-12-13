<?php

namespace App\Enums;

enum ReplacementStatus: string
{
    case WaitingSubstitute = 'waiting_substitute';
    case WaitingConfirmation = 'waiting_confirmation';
    case WaitingAdmin = 'waiting_admin';
    case NeedsFollowUp = 'needs_follow_up';
    case Escalated = 'escalated';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Expired = 'expired';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::WaitingSubstitute => 'Menunggu Pengganti',
            self::WaitingConfirmation => 'Menunggu Konfirmasi',
            self::WaitingAdmin => 'Menunggu Admin',
            self::NeedsFollowUp => 'Perlu Tindak Lanjut',
            self::Escalated => 'Dieskalasi',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Withdrawn => 'Ditarik',
            self::Expired => 'Kedaluwarsa',
            self::Rescheduled => 'Dijadwalkan Ulang',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Kasus yang masih berjalan dan perlu penanganan.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::WaitingSubstitute, self::WaitingConfirmation, self::WaitingAdmin, self::NeedsFollowUp, self::Escalated];
    }

    public function tone(): string
    {
        return match ($this) {
            self::Approved => 'success',
            self::NeedsFollowUp, self::Escalated, self::Rejected, self::Expired => 'warning',
            self::Withdrawn, self::Cancelled, self::Rescheduled => 'neutral',
            default => 'info',
        };
    }
}
