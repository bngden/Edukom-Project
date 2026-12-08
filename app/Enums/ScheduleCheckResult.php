<?php

namespace App\Enums;

/**
 * Hasil satu pemeriksaan publikasi (AC-AD-07.5, 07.7): Lolos, Tidak Lolos, atau Belum Diperiksa bila datanya belum
 * tersedia. Belum Diperiksa tidak menyebabkan Tidak Lolos.
 */
enum ScheduleCheckResult: string
{
    case Passed = 'passed';
    case Failed = 'failed';
    case Unchecked = 'unchecked';

    public function label(): string
    {
        return match ($this) {
            self::Passed => 'Lolos',
            self::Failed => 'Tidak Lolos',
            self::Unchecked => 'Belum Diperiksa',
        };
    }
}
