<?php

namespace App\Enums;

enum ObjectionSubject: string
{
    case Sessions = 'sessions';
    case Rate = 'rate';
    case Distance = 'distance';
    case Bonus = 'bonus';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Sessions => 'Jumlah sesi',
            self::Rate => 'Besaran',
            self::Distance => 'Jarak',
            self::Bonus => 'Bonus',
            self::Adjustment => 'Penyesuaian',
        };
    }
}
