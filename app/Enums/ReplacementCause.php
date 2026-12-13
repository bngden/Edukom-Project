<?php

namespace App\Enums;

enum ReplacementCause: string
{
    case Leave = 'leave';
    case TutorInactive = 'tutor_inactive';

    public function label(): string
    {
        return match ($this) {
            self::Leave => 'Izin tentor',
            self::TutorInactive => 'Tentor nonaktif',
        };
    }
}
