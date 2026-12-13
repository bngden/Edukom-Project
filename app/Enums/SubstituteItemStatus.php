<?php

namespace App\Enums;

enum SubstituteItemStatus: string
{
    case WaitingResponse = 'waiting_response';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case AdminRejected = 'admin_rejected';

    public function label(): string
    {
        return match ($this) {
            self::WaitingResponse => 'Menunggu Respons',
            self::Accepted => 'Diterima',
            self::Declined => 'Ditolak',
            self::Expired => 'Kedaluwarsa',
            self::Cancelled => 'Dibatalkan',
            self::AdminRejected => 'Ditolak Admin',
        };
    }
}
