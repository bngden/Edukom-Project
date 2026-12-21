<?php

namespace App\Domain\Grouping;

use App\Domain\Calendar\SchoolCalendar;
use App\Enums\DeviceCondition;
use App\Enums\DeviceStatus;
use App\Enums\Semester;
use App\Models\Device;
use App\Models\School;
use App\Models\Tutor;
use App\Models\TutorAvailability;
use Carbon\CarbonInterface;

/**
 * Sumber isian otomatis rencana sesi: tentor tersedia per hari (dari ketersediaan tentor, TN-01) dan laptop
 * layak pakai (dari inventaris perangkat, AD-29/30). Dihitung di server agar Admin tidak mengetik manual.
 */
class SessionPlanSources
{
    /**
     * Jumlah tentor aktif yang punya ketersediaan berlaku pada hari sekolah. Dipakai angka terkecil di antara hari
     * yang punya jam sekolah (paling aman untuk perencanaan); tanpa jam sekolah, angka terbesar dari Senin–Sabtu.
     */
    public static function tutorsPerDay(School $school, string $academicYear, Semester $semester, ?CarbonInterface $on = null): int
    {
        $on ??= today();

        $rows = TutorAvailability::query()
            ->whereNull('superseded_at')
            ->whereDate('valid_until', '>=', $on->toDateString())
            ->get(['tutor_id', 'weekday']);

        if ($rows->isEmpty()) {
            return 0;
        }

        $activeIds = Tutor::query()->whereIn('id', $rows->pluck('tutor_id')->unique())->with('statusChanges')->get()
            ->filter(fn (Tutor $t) => $t->statusOn($on)->canBeAssigned())
            ->pluck('id')->all();

        $perWeekday = $rows->filter(fn ($r) => in_array($r->tutor_id, $activeIds, true))
            ->groupBy('weekday')
            ->map(fn ($day) => $day->pluck('tutor_id')->unique()->count());

        $schoolDays = SchoolCalendar::hours($school, $academicYear, $semester)->pluck('weekday')
            ->map(fn ($d) => (int) ($d->value ?? $d))->unique();

        if ($schoolDays->isNotEmpty()) {
            return (int) $schoolDays->map(fn (int $d) => $perWeekday[$d] ?? 0)->min();
        }

        return (int) ($perWeekday->max() ?? 0);
    }

    /**
     * Laptop layak pakai di inventaris: jenis perangkat bernama "laptop", status Tersedia atau Terdistribusi,
     * kondisi Baik atau Cukup.
     */
    public static function laptopsAvailable(): int
    {
        return Device::query()
            ->whereHas('type', fn ($q) => $q->where('name', 'like', '%laptop%'))
            ->whereIn('status', [DeviceStatus::Available->value, DeviceStatus::Distributed->value])
            ->whereIn('condition', [DeviceCondition::Good->value, DeviceCondition::Fair->value])
            ->count();
    }
}
