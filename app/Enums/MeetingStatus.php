<?php

namespace App\Enums;

/**
 * Status Pertemuan (ADM-08): Draf, Terbit, Dibatalkan.
 */
enum MeetingStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Terbit',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Published => 'info',
            self::Cancelled => 'danger',
        };
    }
}
