<?php

namespace App\Enums;

/**
 * Status keikutsertaan siswa pada satu sekolah dan tahun ajaran (AC-ADM-02.12).
 * Hanya siswa Validated yang dapat ditempatkan dalam kelompok.
 */
enum EnrollmentStatus: string
{
    case Validated = 'validated';
    case PendingValidation = 'pending_validation';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Validated => 'Tervalidasi',
            self::PendingValidation => 'Menunggu Validasi',
            self::Withdrawn => 'Keluar',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Validated => 'success',
            self::PendingValidation => 'warning',
            self::Withdrawn => 'neutral',
        };
    }

    public function canJoinGroup(): bool
    {
        return $this === self::Validated;
    }
}
