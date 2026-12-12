<?php

namespace App\Enums;

/**
 * Status perangkat (AC-AD-30.5). Nonaktif = tidak dipakai lagi; riwayatnya tetap ada.
 */
enum DeviceStatus: string
{
    case Available = 'available';
    case Distributed = 'distributed';
    case Damaged = 'damaged';
    case Repair = 'repair';
    case Lost = 'lost';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Distributed => 'Terdistribusi',
            self::Damaged => 'Rusak',
            self::Repair => 'Perbaikan',
            self::Lost => 'Hilang',
            self::Inactive => 'Nonaktif',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Distributed => 'info',
            self::Damaged, self::Lost => 'danger',
            self::Repair => 'warning',
            self::Inactive => 'neutral',
        };
    }

    /**
     * Status yang dapat dipilih Admin langsung. Nonaktif lewat aksi nonaktifkan.
     *
     * @return list<self>
     */
    public static function settable(): array
    {
        return [self::Available, self::Distributed, self::Damaged, self::Repair, self::Lost];
    }
}
