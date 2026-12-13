<?php

namespace App\Enums;

enum CorrectionStatus: string
{
    case Pending = 'pending';
    case InfoRequested = 'info_requested';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Keputusan',
            self::InfoRequested => 'Menunggu Informasi Tambahan',
            self::Accepted => 'Diterima',
            self::Rejected => 'Ditolak',
            self::Withdrawn => 'Ditarik',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::InfoRequested => 'info',
            self::Accepted => 'success',
            self::Rejected => 'danger',
            self::Withdrawn => 'neutral',
        };
    }

    /** @return list<self> */
    public static function open(): array
    {
        return [self::Pending, self::InfoRequested];
    }
}
