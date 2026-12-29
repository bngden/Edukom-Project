<?php

namespace App\Domain\Calendar;

use App\Models\NationalHoliday;
use App\Models\ScheduleAgreement;
use Carbon\CarbonImmutable;

/**
 * Pratinjau dampak kalender pada satu kesepakatan: tanggal pelaksanaan yang akan dilewati karena libur nasional,
 * cuti bersama, atau tanggal tidak efektif. Hanya memberi tahu Admin; tidak memblokir penyimpanan, dan memakai
 * aturan yang sama dengan penyusunan jadwal (NonEffectiveDate::affects). "Sudah lewat" tidak dihitung.
 */
class AgreementImpact
{
    /**
     * @return list<array{row: string, weekday: string, dates: list<array{date: string, reason: string, kind: string}>, total: int}>
     */
    public static function for(ScheduleAgreement $agreement): array
    {
        if ($agreement->starts_on === null || $agreement->ends_on === null || $agreement->rows->isEmpty()) {
            return [];
        }

        $agreement->loadMissing(['school', 'rows.group.division.classes', 'rows.program:id,code']);
        $calendar = SchoolCalendar::between($agreement->school, $agreement->starts_on, $agreement->ends_on);
        $holidays = $calendar['holidays']->keyBy(fn (NationalHoliday $h) => $h->date->toDateString());
        $duration = SchoolCalendar::sessionMinutes();

        return $agreement->rows->map(function ($row) use ($agreement, $holidays, $calendar, $duration) {
            $start = $row->startMinutes();
            $end = $start + (int) $duration;
            $classes = $row->group->division?->classes ?? [];
            $weekday = $row->weekday->value;
            $hits = [];
            $total = 0;

            for ($day = $agreement->starts_on->addDays(($weekday - $agreement->starts_on->dayOfWeekIso + 7) % 7); $day->lte($agreement->ends_on); $day = $day->addWeek()) {
                $total++;
                $key = $day->toDateString();
                if ($holiday = $holidays->get($key)) {
                    $hits[] = ['date' => $key, 'kind' => $holiday->type === 'cuti_bersama' ? 'joint' : 'holiday', 'reason' => $holiday->typeLabel().': '.$holiday->name];
                } elseif ($ne = $calendar['non_effective']->first(fn ($n) => $n->affects($day, $classes, $start, $end))) {
                    $hits[] = ['date' => $key, 'kind' => 'non_effective', 'reason' => 'Tanggal tidak efektif: '.$ne->description];
                }
            }

            return ['row' => $row->group->label().' · '.$row->program->code, 'weekday' => $row->weekday->label(), 'dates' => $hits, 'total' => $total];
        })->values()->all();
    }

    public static function dateLabel(string $date): string
    {
        return CarbonImmutable::parse($date)->locale('id')->translatedFormat('D, j M');
    }
}
