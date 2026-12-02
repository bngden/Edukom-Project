<?php

namespace App\Enums;

/**
 * Cakupan semester satu catatan kerja sama sekolah (AD-01).
 */
enum SemesterScope: string
{
    case Odd = 'odd';
    case Even = 'even';
    case Full = 'full';

    public function label(): string
    {
        return match ($this) {
            self::Odd => 'Ganjil',
            self::Even => 'Genap',
            self::Full => 'Ganjil & Genap',
        };
    }
}
