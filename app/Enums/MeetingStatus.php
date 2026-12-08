<?php

namespace App\Enums;

/**
 * Status Pertemuan (AD-07, AD-08): Draf, Siap Terbit, Terbit, Dibatalkan.
 */
enum MeetingStatus: string
{
    case Draft = 'draft';
    case Ready = 'ready';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Ready => 'Siap Terbit',
            self::Published => 'Terbit',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Ready => 'warning',
            self::Published => 'info',
            self::Cancelled => 'danger',
        };
    }

    /**
     * Status yang ikut diperiksa bentrok (AC-AD-07.5 hal 1–3).
     *
     * @return list<self>
     */
    public static function occupying(): array
    {
        return [self::Draft, self::Ready, self::Published];
    }
}
