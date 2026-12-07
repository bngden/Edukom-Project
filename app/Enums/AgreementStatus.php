<?php

namespace App\Enums;

/**
 * Status kesepakatan jadwal, dihitung dari isinya (AC-AD-06.8). Belum Lengkap tidak dapat dipakai menyusun jadwal.
 */
enum AgreementStatus: string
{
    case Complete = 'complete';
    case Incomplete = 'incomplete';

    public function label(): string
    {
        return match ($this) {
            self::Complete => 'Lengkap',
            self::Incomplete => 'Belum Lengkap',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Complete => 'success',
            self::Incomplete => 'warning',
        };
    }
}
