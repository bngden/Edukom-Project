<?php

namespace App\Enums;

/**
 * Status jadwal satu kesepakatan (AD-07, AD-08): Draf, Siap Terbit, Terbit.
 */
enum ScheduleStatus: string
{
    case Draft = 'draft';
    case Ready = 'ready';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Ready => 'Siap Terbit',
            self::Published => 'Terbit',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Ready => 'warning',
            self::Published => 'info',
        };
    }
}
