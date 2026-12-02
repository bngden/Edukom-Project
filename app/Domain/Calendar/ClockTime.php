<?php

namespace App\Domain\Calendar;

/**
 * Jam dalam satu hari sebagai menit sejak 00.00 (Asia/Jakarta). Satu tempat untuk aturan jam AD-06:
 * isian menerima "07.30" atau "07:30", tampilan memakai "07.30", dan irisan memakai rentang setengah
 * terbuka [mulai, selesai) sehingga 08.00–09.10 dan 09.10–10.20 tidak beririsan (AC-ADM-08.6).
 */
final class ClockTime
{
    /** Pola isian jam: HH.MM atau HH:MM, 00.00 sampai 23.59 (detik dari kolom TIME diabaikan). */
    public const PATTERN = '/^([01]\d|2[0-3])[.:]([0-5]\d)(:\d{2})?$/';

    public static function isValid(?string $value): bool
    {
        return is_string($value) && preg_match(self::PATTERN, trim($value)) === 1;
    }

    /**
     * "07.30", "07:30", atau "07:30:00" → 450.
     */
    public static function toMinutes(string $value): int
    {
        if (! preg_match(self::PATTERN, trim($value), $m)) {
            throw new \InvalidArgumentException("Jam tidak valid: {$value}");
        }

        return (int) $m[1] * 60 + (int) $m[2];
    }

    /**
     * Bentuk simpan kolom TIME: "07:30:00".
     */
    public static function toStorage(string $value): string
    {
        $minutes = self::toMinutes($value);

        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Bentuk tampil: 450 atau "07:30:00" → "07.30".
     */
    public static function format(int|string $value): string
    {
        $minutes = is_int($value) ? $value : self::toMinutes($value);

        return sprintf('%02d.%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Dua rentang [aStart, aEnd) dan [bStart, bEnd) beririsan; rentang yang hanya bersentuhan tidak.
     */
    public static function overlaps(int $aStart, int $aEnd, int $bStart, int $bEnd): bool
    {
        return $aStart < $bEnd && $bStart < $aEnd;
    }

    /**
     * Rentang [start, end) termuat utuh di dalam [outerStart, outerEnd).
     */
    public static function within(int $start, int $end, int $outerStart, int $outerEnd): bool
    {
        return $start >= $outerStart && $end <= $outerEnd;
    }
}
