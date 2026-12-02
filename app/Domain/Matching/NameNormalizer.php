<?php

namespace App\Domain\Matching;

use Illuminate\Support\Str;

/**
 * Penyamaan penulisan nama, dipakai bersama pencocokan sekolah (AC-AD-01.1) dan siswa (AC-ADM-02.6,
 * yang menyebut nama siswa disamakan "dengan cara yang sama seperti nama sekolah").
 *
 * Singkatan hanya dibakukan bila pemanggil memberi petanya; nama orang tidak memakainya.
 */
class NameNormalizer
{
    /**
     * Huruf kecil, tanda baca dibuang, spasi ganda dirapatkan, lalu singkatan dibakukan.
     *
     * @param  array<string, string>  $abbreviations  dipetakan sebagai kata utuh
     */
    public static function normalize(string $name, array $abbreviations = []): string
    {
        $value = Str::lower(trim($name));
        $value = preg_replace('/[^\p{L}\p{N}\s.]+/u', ' ', $value) ?? $value;
        $value = self::squish($value);

        foreach ($abbreviations as $from => $to) {
            $value = preg_replace('/\b'.preg_quote($from, '/').'\b/u', $to, $value) ?? $value;
        }

        return self::squish(str_replace('.', '', $value));
    }

    /**
     * Kemiripan dua nama yang sudah dinormalkan, 0-100.
     */
    public static function similarity(string $a, string $b): int
    {
        if ($a === '' || $b === '') {
            return 0;
        }

        similar_text($a, $b, $percent);

        return (int) round($percent);
    }

    /**
     * Dua nama dianggap "beda tipis" bila selisih hurufnya paling banyak 1 untuk nama sampai
     * 10 huruf, atau paling banyak 2 untuk nama yang lebih panjang (AC-ADM-02.6e).
     */
    public static function differsSlightly(string $a, string $b): bool
    {
        if ($a === '' || $b === '' || $a === $b) {
            return false;
        }

        $tolerance = max(mb_strlen($a), mb_strlen($b)) <= 10 ? 1 : 2;

        return levenshtein($a, $b) <= $tolerance;
    }

    /**
     * Spasi ganda dirapatkan dan spasi di tepi dibuang. Dipakai juga untuk nama kelas (AC-ADM-02.3).
     */
    public static function squish(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    /**
     * Isian NIS/NISN: kosong, spasi, dan tanda hubung dianggap tidak diisi; nol di depan dipertahankan.
     * Satu definisi untuk pencocokan dan penyimpanan agar keduanya sepakat apa arti "kosong".
     */
    public static function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return in_array($value, ['', '-'], true) ? null : $value;
    }
}
