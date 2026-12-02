<?php

namespace App\Enums;

/**
 * Hasil pencocokan satu baris data siswa dengan identitas tersimpan (AC-ADM-02.6).
 *
 * Matched memakai identitas yang sudah ada, New membuat identitas baru, dan Held tidak diproses
 * sampai Admin memutuskan (AC-ADM-02.7).
 */
enum StudentMatchResult: string
{
    case Matched = 'matched';
    case New = 'new';
    case Held = 'held';
    case AlreadyEnrolled = 'already_enrolled';

    public function label(): string
    {
        return match ($this) {
            self::Matched => 'Cocok',
            self::New => 'Siswa Baru',
            self::Held => 'Ditahan',
            self::AlreadyEnrolled => 'Sudah Terdaftar',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Matched => 'success',
            self::New => 'info',
            self::Held => 'warning',
            self::AlreadyEnrolled => 'neutral',
        };
    }

    /**
     * Baris Sudah Terdaftar bukan kesalahan (AC-ADM-02.10).
     */
    public function isProblem(): bool
    {
        return $this === self::Held;
    }
}
