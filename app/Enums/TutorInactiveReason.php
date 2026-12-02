<?php

namespace App\Enums;

/**
 * Alasan tentor nonaktif (AC-ADM-05.4). Alasan Leave wajib disertai tanggal kembali, dan
 * tentor otomatis aktif kembali pada tanggal itu.
 */
enum TutorInactiveReason: string
{
    case Resign = 'resign';
    case Leave = 'leave';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Resign => 'Keluar',
            self::Leave => 'Cuti',
            self::Other => 'Lainnya',
        };
    }

    public function requiresReturnDate(): bool
    {
        return $this === self::Leave;
    }

    public function requiresNote(): bool
    {
        return $this === self::Other;
    }
}
