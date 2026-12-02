<?php

namespace App\Domain\Grouping;

use App\Domain\Calendar\ClockTime;
use App\Enums\Weekday;

/**
 * Rumus AD-04 tanpa akses data, agar dapat diuji langsung dengan contoh SRS (AC-ADM-04.2, 04.3, 04.9, 04.10).
 */
final class GroupMath
{
    /**
     * Kapasitas kelompok C = min(L × S, B) (AC-ADM-04.2).
     */
    public static function capacity(int $laptops, int $studentsPerLaptop, int $maxMembers): int
    {
        return min($laptops * $studentsPerLaptop, $maxMembers);
    }

    /**
     * Jumlah kelompok minimum G = ceil(N ÷ C); N = 0 menghasilkan 0 (AC-ADM-04.2).
     */
    public static function minimumGroups(int $students, int $capacity): int
    {
        return $students === 0 ? 0 : intdiv($students + $capacity - 1, $capacity);
    }

    /**
     * Ukuran setiap kelompok dengan selisih paling banyak 1, yang lebih besar lebih dulu
     * (31 siswa, 3 kelompok → 11, 10, 10; AC-ADM-04.3).
     *
     * @return list<int>
     */
    public static function evenSizes(int $students, int $groups): array
    {
        if ($groups === 0) {
            return [];
        }

        $base = intdiv($students, $groups);
        $extra = $students % $groups;

        return array_map(fn (int $i) => $base + ($i < $extra ? 1 : 0), range(0, $groups - 1));
    }

    /**
     * Sesi maksimum per hari: jumlah floor(panjang setiap rentang ÷ d) (AC-ADM-04.9, contoh 04.10c).
     *
     * @param  list<array{0: int, 1: int}>  $ranges  [mulai, selesai] dalam menit
     */
    public static function sessionsPerDay(array $ranges, int $sessionMinutes): int
    {
        return array_sum(array_map(fn (array $r) => intdiv(max(0, $r[1] - $r[0]), $sessionMinutes), $ranges));
    }

    /**
     * Rencana sesi (AC-ADM-04.9). Hari dipilih dari Qmaks terbesar lebih dulu sampai jumlah sesi ≥ Q; bila jam
     * sekolah sama tiap hari hasilnya H = ceil(Q ÷ Qmaks), sama dengan rumus SRS.
     *
     * @param  array<int, list<array{0: int, 1: int}>>  $hoursByWeekday  rentang jam sekolah per hari ISO
     * @return array<string, mixed>
     */
    public static function sessionPlan(
        int $groups,
        int $largestGroup,
        int $studentsPerLaptop,
        int $tutorsPerDay,
        int $tutorsPerSession,
        ?int $laptops,
        bool $schoolComputers,
        int $sessionMinutes,
        array $hoursByWeekday,
    ): array {
        $byTutors = intdiv($tutorsPerDay, $tutorsPerSession);
        $laptopNeed = $largestGroup === 0 ? 0 : intdiv($largestGroup + $studentsPerLaptop - 1, $studentsPerLaptop);   // u
        $byLaptops = $schoolComputers || $laptopNeed === 0 ? null : intdiv((int) $laptops, $laptopNeed);
        $parallel = $byLaptops === null ? $byTutors : min($byTutors, $byLaptops);                                     // p

        $shortages = [];

        if ($byTutors === 0) {
            $shortages[] = "Tentor tersedia ({$tutorsPerDay}) kurang dari tentor per sesi ({$tutorsPerSession}).";
        }

        if ($byLaptops === 0) {
            $shortages[] = "Laptop layak pakai ({$laptops}) kurang dari kebutuhan kelompok terbesar ({$laptopNeed} laptop).";
        }

        $base = [
            'groups' => $groups,
            'laptop_need_largest' => $laptopNeed,
            'parallel' => $parallel,
            'spare_tutors' => $tutorsPerDay - $byTutors * $tutorsPerSession,
            'shortages' => $shortages,
        ];

        if ($parallel === 0) {
            return [...$base, 'sessions' => null, 'max_sessions_per_day' => null, 'days' => null, 'weekdays' => [], 'per_day' => []];
        }

        $sessions = $groups === 0 ? 0 : intdiv($groups + $parallel - 1, $parallel);                                  // Q

        $perDay = [];
        foreach ($hoursByWeekday as $weekday => $ranges) {
            $perDay[(int) $weekday] = self::sessionsPerDay($ranges, $sessionMinutes);
        }
        $perDay = array_filter($perDay, fn (int $n) => $n > 0);
        ksort($perDay);

        if ($perDay === []) {
            return [...$base, 'sessions' => $sessions, 'max_sessions_per_day' => null, 'days' => null, 'weekdays' => [], 'per_day' => [],
                'shortages' => [...$shortages, 'Jam sekolah belum dicatat, atau tidak ada rentang yang cukup untuk satu sesi.']];
        }

        // Hari dengan sesi terbanyak dulu; seri diurutkan dari Senin.
        $ranked = $perDay;
        uksort($ranked, fn (int $a, int $b) => [$perDay[$b], $a] <=> [$perDay[$a], $b]);

        $chosen = [];
        $covered = 0;
        foreach ($ranked as $weekday => $count) {
            if ($covered >= $sessions) {
                break;
            }
            $chosen[] = $weekday;
            $covered += $count;
        }
        sort($chosen);

        if ($covered < $sessions) {
            $shortages[] = "Jam sekolah sepekan hanya cukup untuk {$covered} sesi, kurang dari {$sessions} sesi yang dibutuhkan.";
        }

        return [
            ...$base,
            'shortages' => $shortages,
            'sessions' => $sessions,
            'max_sessions_per_day' => max($perDay),
            'days' => $covered < $sessions ? null : count($chosen),
            'weekdays' => array_map(fn (int $d) => ['weekday' => $d, 'label' => Weekday::from($d)->label(), 'sessions' => $perDay[$d]], $chosen),
            'per_day' => array_map(fn (int $d) => ['weekday' => $d, 'label' => Weekday::from($d)->label(), 'sessions' => $perDay[$d]], array_keys($perDay)),
        ];
    }

    /**
     * Rentang jam "07.30–11.30" → [450, 690] untuk dipakai sessionPlan.
     *
     * @return array{0: int, 1: int}
     */
    public static function range(string $start, string $end): array
    {
        return [ClockTime::toMinutes($start), ClockTime::toMinutes($end)];
    }
}
