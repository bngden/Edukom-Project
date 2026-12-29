<?php

namespace App\Domain\Calendar;

use App\Models\NationalHoliday;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Peristiwa kalender per tanggal untuk tampilan bulanan: libur nasional, hari keagamaan, cuti bersama,
 * tanggal tidak efektif sekolah, dan Pertemuan. Hanya menyusun data; tidak mengubah apa pun.
 *
 * Bentuk satu peristiwa: ['kind' => holiday|joint|non_effective|meeting, 'label' => string, 'time' => ?string, 'href' => ?string]
 */
class CalendarEvents
{
    /** @return array<string, list<array<string, mixed>>> */
    public static function holidays(CarbonInterface $from, CarbonInterface $to): array
    {
        $out = [];
        NationalHoliday::query()->whereBetween('date', [$from->toDateString(), $to->toDateString()])->orderBy('date')->get()
            ->each(function (NationalHoliday $h) use (&$out) {
                $out[$h->date->toDateString()][] = ['kind' => $h->type === 'cuti_bersama' ? 'joint' : 'holiday', 'label' => $h->name, 'time' => null, 'href' => null];
            });

        return $out;
    }

    /**
     * @param  iterable<\App\Models\NonEffectiveDate>  $nonEffective
     * @return array<string, list<array<string, mixed>>>
     */
    public static function nonEffective(iterable $nonEffective, CarbonInterface $from, CarbonInterface $to): array
    {
        $out = [];
        foreach ($nonEffective as $ne) {
            for ($d = max($ne->starts_on->startOfDay(), $from->startOfDay()); $d->lte(min($ne->ends_on, $to)); $d = $d->addDay()) {
                $out[$d->toDateString()][] = ['kind' => 'non_effective', 'label' => (string) $ne->description, 'time' => null, 'href' => null];
            }
        }

        return $out;
    }

    /**
     * @param  Collection<int, array<string, mixed>>|iterable<array<string, mixed>>  $meetings  elemen: date, time, label, href
     * @return array<string, list<array<string, mixed>>>
     */
    public static function meetings(iterable $meetings): array
    {
        $out = [];
        foreach ($meetings as $m) {
            $out[$m['date']][] = ['kind' => 'meeting', 'label' => $m['label'], 'time' => $m['time'] ?? null, 'href' => $m['href'] ?? null];
        }

        return $out;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  ...$sets
     * @return array<string, list<array<string, mixed>>>
     */
    public static function merge(array ...$sets): array
    {
        $out = [];
        foreach ($sets as $set) {
            foreach ($set as $date => $events) {
                $out[$date] = [...($out[$date] ?? []), ...$events];
            }
        }
        // Libur dulu, lalu tanggal tidak efektif, lalu Pertemuan (urut jam).
        $rank = ['holiday' => 0, 'joint' => 1, 'non_effective' => 2, 'meeting' => 3];
        foreach ($out as $date => $events) {
            usort($events, fn ($a, $b) => [$rank[$a['kind']], (string) $a['time']] <=> [$rank[$b['kind']], (string) $b['time']]);
            $out[$date] = $events;
        }
        ksort($out);

        return $out;
    }
}
