<?php

namespace App\Enums;

/** Status ketersediaan tentor pada satu waktu (AC-AD-07.6, AC-TN-01). */
enum AvailabilityStatus: string
{
    case Available = 'available';
    case Unavailable = 'unavailable';
    case NotFilled = 'not_filled';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Unavailable => 'Tidak Tersedia',
            self::NotFilled => 'Belum Mengisi',
        };
    }
}
