<?php

namespace App\Enums;

enum DeviceCondition: string
{
    case Good = 'good';
    case Fair = 'fair';
    case Poor = 'poor';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Baik',
            self::Fair => 'Cukup',
            self::Poor => 'Kurang',
        };
    }
}
