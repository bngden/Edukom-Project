<?php

namespace App\Enums;

/**
 * Status keaktifan tentor pada suatu tanggal (AC-ADM-05.4, 05.5).
 */
enum TutorStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'neutral',
        };
    }

    /**
     * Tentor nonaktif pada tanggal Pertemuan ditolak untuk penugasan baru (AC-ADM-05.6).
     */
    public function canBeAssigned(): bool
    {
        return $this === self::Active;
    }
}
