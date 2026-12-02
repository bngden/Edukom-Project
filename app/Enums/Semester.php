<?php

namespace App\Enums;

/**
 * Semester dalam satu tahun ajaran (AD-03). Berbeda dari SemesterScope yang dipakai catatan
 * kerja sama: di sini satu penetapan program selalu untuk satu semester.
 */
enum Semester: string
{
    case Odd = 'odd';
    case Even = 'even';

    public function label(): string
    {
        return match ($this) {
            self::Odd => 'Ganjil',
            self::Even => 'Genap',
        };
    }
}
