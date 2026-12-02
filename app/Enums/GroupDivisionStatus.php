<?php

namespace App\Enums;

/**
 * Status pembagian kelompok (AC-ADM-04.5). Kelompok dari pembagian Draf tidak dapat dijadwalkan.
 */
enum GroupDivisionStatus: string
{
    case Draft = 'draft';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Final => 'Final',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Final => 'success',
        };
    }
}
