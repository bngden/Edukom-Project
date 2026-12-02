<?php

namespace App\Domain\Calendar;

use App\Domain\Audit\Audit;
use App\Domain\School\Schools;
use App\Enums\Semester;
use App\Enums\Weekday;
use App\Exceptions\ApiException;
use App\Models\School;
use App\Models\SchoolHour;
use Illuminate\Support\Facades\DB;

/**
 * Rentang jam sekolah per hari, per sekolah per semester (AC-ADM-07.2). Satu set jam satu semester
 * diganti utuh; nilai sebelum dan sesudahnya tercatat di riwayat agar perubahan jam sekolah dapat
 * memicu penanda Perlu Ditinjau pada TA2.3 (AC-KU-07.1).
 */
class SchoolHours
{
    /**
     * @param  list<array{weekday: int, starts_at: string, ends_at: string}>  $ranges  set lengkap; kosong = hapus semua
     */
    public static function replace(School $school, string $academicYear, Semester $semester, array $ranges): void
    {
        $normalized = self::normalize($ranges);

        DB::transaction(function () use ($school, $academicYear, $semester, $normalized) {
            Schools::assertActive($school);

            $current = SchoolCalendar::hours($school, $academicYear, $semester);
            $before = self::summary($current);
            $after = self::summary($normalized);

            if ($before === $after) {
                return;
            }

            SchoolHour::query()
                ->where('school_id', $school->id)
                ->where('academic_year', $academicYear)
                ->where('semester', $semester)
                ->delete();

            foreach ($normalized as $range) {
                SchoolHour::query()->create([
                    'school_id' => $school->id,
                    'academic_year' => $academicYear,
                    'semester' => $semester,
                    'weekday' => $range['weekday'],
                    'starts_at' => ClockTime::toStorage($range['starts_at']),
                    'ends_at' => ClockTime::toStorage($range['ends_at']),
                ]);
            }

            Audit::record('school_hours.replaced', [
                'type' => (new School)->getMorphClass(),
                'id' => $school->id,
                'label' => $school->name.' — jam sekolah '.$academicYear.' '.$semester->label(),
            ], ['hours' => $before], ['hours' => $after]);
        });
    }

    /**
     * Jam selesai setelah jam mulai, dan rentang satu hari tidak beririsan ([mulai, selesai), AC-ADM-08.6).
     *
     * @param  list<array{weekday: int, starts_at: string, ends_at: string}>  $ranges
     * @return list<array{weekday: int, starts_at: string, ends_at: string, start: int, end: int}>
     */
    private static function normalize(array $ranges): array
    {
        $rows = [];

        foreach (array_values($ranges) as $i => $range) {
            $start = ClockTime::toMinutes($range['starts_at']);
            $end = ClockTime::toMinutes($range['ends_at']);

            if ($end <= $start) {
                throw ApiException::validation('Jam selesai harus setelah jam mulai.', [
                    "ranges.{$i}.ends_at" => ['Jam selesai harus setelah jam mulai.'],
                ]);
            }

            $rows[] = ['weekday' => (int) $range['weekday'], 'starts_at' => $range['starts_at'], 'ends_at' => $range['ends_at'], 'start' => $start, 'end' => $end, 'index' => $i];
        }

        usort($rows, fn ($a, $b) => [$a['weekday'], $a['start']] <=> [$b['weekday'], $b['start']]);

        for ($k = 1; $k < count($rows); $k++) {
            [$prev, $row] = [$rows[$k - 1], $rows[$k]];

            if ($prev['weekday'] === $row['weekday'] && ClockTime::overlaps($prev['start'], $prev['end'], $row['start'], $row['end'])) {
                $day = Weekday::from($row['weekday'])->label();

                throw ApiException::validation("Rentang jam sekolah hari {$day} beririsan.", [
                    "ranges.{$row['index']}.starts_at" => ["Beririsan dengan rentang {$day} ".ClockTime::format($prev['start']).'–'.ClockTime::format($prev['end']).'.'],
                ]);
            }
        }

        return array_map(fn ($r) => array_diff_key($r, ['index' => true]), $rows);
    }

    /**
     * Ringkasan untuk riwayat: "Senin 07.30–09.30" dst., urut hari lalu jam.
     *
     * @param  iterable<SchoolHour|array<string, mixed>>  $ranges
     * @return list<string>
     */
    private static function summary(iterable $ranges): array
    {
        $lines = [];

        foreach ($ranges as $r) {
            [$day, $start, $end] = $r instanceof SchoolHour
                ? [$r->weekday, $r->startMinutes(), $r->endMinutes()]
                : [Weekday::from($r['weekday']), $r['start'], $r['end']];

            $lines[] = $day->label().' '.ClockTime::format($start).'–'.ClockTime::format($end);
        }

        return $lines;
    }
}
