<?php

namespace App\Enums;

/**
 * Asal nilai jarak domisili tentor ke sekolah (KU-01.3).
 */
enum DistanceSource: string
{
    case Manual = 'manual';
    case StraightLine = 'straight_line';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Diisi Admin',
            self::StraightLine => 'Perkiraan garis lurus',
        };
    }

    /**
     * Perkiraan garis lurus bukan jarak tempuh jalan, jadi perlu ditandai di tampilan.
     */
    public function isEstimate(): bool
    {
        return $this === self::StraightLine;
    }
}
