<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

/**
 * Semester dalam satu tahun ajaran. Kesepakatan dan jadwal berlaku per semester (D12).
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

    /**
     * Batas tanggal semester: Ganjil 1 Juli–31 Desember tahun pertama, Genap 1 Januari–30 Juni tahun kedua
     * (asumsi tahun ajaran AD-01; kalender akademik resmi belum ada).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function bounds(string $academicYear): array
    {
        [$first, $second] = array_map('intval', explode('/', $academicYear));

        return $this === self::Odd
            ? [CarbonImmutable::create($first, 7, 1)->startOfDay(), CarbonImmutable::create($first, 12, 31)->startOfDay()]
            : [CarbonImmutable::create($second, 1, 1)->startOfDay(), CarbonImmutable::create($second, 6, 30)->startOfDay()];
    }
}
