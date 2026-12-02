<?php

namespace App\Enums;

/**
 * Hasil satu pemeriksaan publikasi (AC-ADM-08.5, 08.7): Lolos, Ditolak, atau Belum Diperiksa bila datanya belum
 * tersedia. Belum Diperiksa tidak menghalangi penerbitan.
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
            self::Failed => 'Ditolak',
            self::Unchecked => 'Belum Diperiksa',
        };
    }
}
