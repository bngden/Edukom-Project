<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Transfer = 'transfer';

    public function label(): string
    {
        return $this === self::Cash ? 'Tunai' : 'Transfer';
    }
}
