<?php

namespace App\Enums;

/**
 * Hasil pencocokan satu baris data siswa dengan identitas tersimpan (AC-AD-02.3, 02.4).
 *
 * Matched memakai identitas yang sudah ada, New membuat identitas baru, Held tidak diproses sampai
 * Admin memutuskan, dan Rejected ditolak tanpa pilihan (NIS dipakai siswa lain di sekolah yang sama).
 */
enum StudentMatchResult: string
{
    case Matched = 'matched';
    case New = 'new';
    case Held = 'held';
    case AlreadyEnrolled = 'already_enrolled';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Matched => 'Cocok',
            self::New => 'Siswa Baru',
            self::Held => 'Ditahan',
            self::AlreadyEnrolled => 'Sudah Terdaftar',
            self::Rejected => 'Ditolak',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Matched => 'success',
            self::New => 'info',
            self::Held => 'warning',
            self::AlreadyEnrolled => 'neutral',
            self::Rejected => 'danger',
        };
    }

    /**
     * Baris Sudah Terdaftar bukan kesalahan (AC-ADM-02.10).
     */
    public function isProblem(): bool
    {
        return $this === self::Held || $this === self::Rejected;
    }
}
