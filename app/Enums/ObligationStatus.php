<?php

namespace App\Enums;

enum ObligationStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return $this === self::Active ? 'Aktif' : 'Dibatalkan';
    }

    public function tone(): string
    {
        return $this === self::Active ? 'success' : 'neutral';
    }
}
