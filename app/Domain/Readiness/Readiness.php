<?php

namespace App\Domain\Readiness;

use App\Domain\Scheduling\ScheduleBoard;
use App\Enums\DeviceSource;
use App\Enums\ReadinessStatus;
use App\Models\Meeting;
use App\Models\MeetingReadinessCorrection;
use App\Models\SchoolCooperation;
use Illuminate\Support\Collection;

/**
 * Status kesiapan perangkat per Pertemuan (AC-AD-10.1, 10.3).
 *
 * Otomatis: sekolah yang memakai komputer sendiri → Perangkat Sekolah; data pengantaran belum ada → Tidak Diketahui;
 * unit terdistribusi ≥ kebutuhan → Siap; belum ada unit dialokasikan maupun terdistribusi → Belum Siap; selain itu
 * Sebagian Siap. Koreksi Admin terbaru berlaku sebagai status efektif tetapi disimpan dan ditampilkan terpisah.
 */
class Readiness
{
    public static function automatic(bool $schoolDevices, int $need, ?array $counts): ReadinessStatus
    {
        if ($schoolDevices) {
            return ReadinessStatus::SchoolDevice;
        }

        if ($counts === null) {
            return ReadinessStatus::Unknown;
        }

        if ($need === 0 || $counts['distributed'] >= $need) {
            return ReadinessStatus::Ready;
        }

        return $counts['allocated'] === 0 && $counts['distributed'] === 0 ? ReadinessStatus::NotReady : ReadinessStatus::Partial;
    }

    /**
     * @param  Collection<int, Meeting>  $meetings  Pertemuan dengan `school` tidak wajib dimuat
     * @return array<int, array{meeting: Meeting, need: int, allocated: int|null, distributed: int|null, automatic: ReadinessStatus, correction: MeetingReadinessCorrection|null, effective: ReadinessStatus}>
     */
    public static function forMeetings(Collection $meetings): array
    {
        if ($meetings->isEmpty()) {
            return [];
        }

        $needs = ScheduleBoard::meetingNeeds($meetings);
        $counts = app(DeviceCounts::class)->forMeetings($meetings);
        $sources = self::deviceSources($meetings);
        $corrections = MeetingReadinessCorrection::query()->whereIn('meeting_id', $meetings->pluck('id'))
            ->with('author:id,name')->orderBy('id')->get()->groupBy('meeting_id')->map->last();

        return $meetings->mapWithKeys(function (Meeting $m) use ($needs, $counts, $sources, $corrections) {
            $schoolDevices = ($sources[$m->school_id.'|'.$m->schedule?->academic_year] ?? null) === DeviceSource::SchoolComputer;
            $row = $counts[$m->id] ?? null;
            $auto = self::automatic($schoolDevices, $needs[$m->id] ?? 0, $row);
            $correction = $corrections->get($m->id);

            return [$m->id => [
                'meeting' => $m,
                'need' => $schoolDevices ? 0 : ($needs[$m->id] ?? 0),
                'allocated' => $row['allocated'] ?? null,
                'distributed' => $row['distributed'] ?? null,
                'automatic' => $auto,
                'correction' => $correction,
                'effective' => $correction?->status ?? $auto,
            ]];
        })->all();
    }

    /**
     * @param  Collection<int, Meeting>  $meetings
     * @return array<string, DeviceSource|null> "school_id|tahun ajaran" => sumber perangkat
     */
    private static function deviceSources(Collection $meetings): array
    {
        $years = $meetings->map(fn (Meeting $m) => $m->schedule?->academic_year)->filter()->unique();

        return SchoolCooperation::query()->whereIn('school_id', $meetings->pluck('school_id')->unique())->whereIn('academic_year', $years)
            ->get(['school_id', 'academic_year', 'device_source'])
            ->mapWithKeys(fn (SchoolCooperation $c) => [$c->school_id.'|'.$c->academic_year => $c->device_source])->all();
    }
}
