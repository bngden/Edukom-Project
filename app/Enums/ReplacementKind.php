<?php

namespace App\Enums;

enum ReplacementKind: string
{
    case Temporary = 'temporary';
    case Permanent = 'permanent';

    public function label(): string
    {
        return match ($this) {
            self::Temporary => 'Sementara',
            self::Permanent => 'Tetap',
        };
    }
}
