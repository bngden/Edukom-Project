<?php

namespace App\Enums;

enum LeaveKind: string
{
    case Planned = 'planned';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Terencana',
            self::Urgent => 'Mendesak',
        };
    }
}
