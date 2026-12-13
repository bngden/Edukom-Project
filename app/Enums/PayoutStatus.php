<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';
    case Delayed = 'delayed';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Dibayar',
            self::Partial => 'Dibayar Sebagian',
            self::Paid => 'Dibayar',
            self::Delayed => 'Tertunda',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Unpaid => 'neutral',
            self::Partial => 'info',
            self::Paid => 'success',
            self::Delayed => 'danger',
        };
    }
}
