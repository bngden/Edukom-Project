<?php

namespace App\Enums;

/**
 * Cakupan tanggal tidak efektif per sekolah (AC-ADM-07.3).
 */
enum NonEffectiveScope: string
{
    case WholeSchool = 'whole_school';
    case Grades = 'grades';
    case Classes = 'classes';

    public function label(): string
    {
        return match ($this) {
            self::WholeSchool => 'Seluruh sekolah',
            self::Grades => 'Tingkat tertentu',
            self::Classes => 'Kelas tertentu',
        };
    }
}
