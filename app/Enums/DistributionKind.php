<?php

namespace App\Enums;

enum DistributionKind: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';
    case SpareDelivery = 'spare_delivery';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Pengantaran',
            self::Pickup => 'Penjemputan',
            self::SpareDelivery => 'Pengantaran Unit Cadangan',
        };
    }

    /**
     * Pengantaran (biasa atau cadangan) memindahkan unit dari kantor ke sekolah.
     */
    public function isDelivery(): bool
    {
        return $this !== self::Pickup;
    }
}
