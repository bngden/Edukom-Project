<?php

namespace App\Enums;

enum DistributionUnitStatus: string
{
    case Pending = 'pending';
    case Scanned = 'scanned';
    case Rejected = 'rejected';
    case NotFound = 'not_found';
    case Removed = 'removed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum dipindai',
            self::Scanned => 'Sudah dipindai',
            self::Rejected => 'Ditolak saat pemindaian',
            self::NotFound => 'Tidak ditemukan',
            self::Removed => 'Dikeluarkan',
        };
    }
}
