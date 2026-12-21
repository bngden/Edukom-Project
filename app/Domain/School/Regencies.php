<?php

namespace App\Domain\School;

/**
 * Penyamaan penulisan kabupaten/kota sekolah, agar "Sleman", "sleman" dan "Kabupaten Sleman"
 * dihitung sebagai satu wilayah yang sama ("Kab. Sleman").
 */
class Regencies
{
    /** Bentuk baku wilayah DIY, dikunci oleh inti namanya (huruf kecil, tanpa awalan). */
    private const KNOWN = [
        'sleman' => 'Kab. Sleman',
        'bantul' => 'Kab. Bantul',
        'kulon progo' => 'Kab. Kulon Progo',
        'gunungkidul' => 'Kab. Gunungkidul',
        'yogyakarta' => 'Kota Yogyakarta',
    ];

    /**
     * @return list<string>
     */
    public static function known(): array
    {
        return array_values(self::KNOWN);
    }

    /**
     * Bentuk baku dari isian bebas. Wilayah yang tidak dikenal hanya dirapikan spasi dan awalannya
     * ("kabupaten x" menjadi "Kab. X", "kota x" menjadi "Kota X").
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim(preg_replace('/\s+/', ' ', $value) ?? '');

        if ($clean === '') {
            return $value === '' ? '' : $clean;
        }

        $isCity = false;
        $hasPrefix = false;
        $core = mb_strtolower($clean);

        if (preg_match('/^(kabupaten|kab\.?|kota madya|kotamadya|kodya|kota)\s+(.+)$/iu', $clean, $m)) {
            $hasPrefix = true;
            $isCity = in_array(mb_strtolower($m[1]), ['kota', 'kota madya', 'kotamadya', 'kodya'], true);
            $core = mb_strtolower(trim($m[2]));
        }

        $core = $core === 'gunung kidul' ? 'gunungkidul' : $core;

        if (isset(self::KNOWN[$core])) {
            return self::KNOWN[$core];
        }

        if (! $hasPrefix) {
            return $clean;
        }

        return ($isCity ? 'Kota ' : 'Kab. ').mb_convert_case($core, MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * Pilihan untuk isian: wilayah baku ditambah wilayah lain yang sudah ada di data.
     *
     * @param  iterable<string>  $existing
     * @return list<string>
     */
    public static function options(iterable $existing = []): array
    {
        $all = self::known();

        foreach ($existing as $value) {
            $all[] = self::normalize($value);
        }

        $all = array_values(array_unique(array_filter($all, fn ($v) => filled($v))));
        sort($all);

        return $all;
    }
}
