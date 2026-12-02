<?php

namespace App\Enums;

/**
 * Hari dalam pekan, bernomor ISO-8601 (1 Senin … 7 Minggu) agar sama dengan Carbon::dayOfWeekIso.
 * Dipakai jam sekolah dan kesepakatan jadwal (AD-06).
 */
enum Weekday: int
{
    case Monday = 1;
    case Tuesday = 2;
    case Wednesday = 3;
    case Thursday = 4;
    case Friday = 5;
    case Saturday = 6;
    case Sunday = 7;

    public function label(): string
    {
        return match ($this) {
            self::Monday => 'Senin',
            self::Tuesday => 'Selasa',
            self::Wednesday => 'Rabu',
            self::Thursday => 'Kamis',
            self::Friday => 'Jumat',
            self::Saturday => 'Sabtu',
            self::Sunday => 'Minggu',
        };
    }
}
