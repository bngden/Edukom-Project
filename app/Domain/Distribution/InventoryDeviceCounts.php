<?php

namespace App\Domain\Distribution;

use App\Domain\Readiness\DeviceCounts;
use App\Enums\DistributionKind;
use App\Enums\DistributionStatus;
use App\Enums\DistributionUnitStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Jumlah unit per Pertemuan dari penugasan pengantaran (AD-31): dialokasikan = unit pada penugasan aktif/selesai,
 * terdistribusi = unit yang sudah dipindai. Null bila Pertemuan belum punya penugasan pengantaran.
 */
class InventoryDeviceCounts implements DeviceCounts
{
    public function forMeetings(Collection $meetings): array
    {
        $rows = DB::table('distribution_assignment_meetings as m')
            ->join('distribution_assignments as a', 'a.id', '=', 'm.distribution_assignment_id')
            ->join('distribution_assignment_units as u', 'u.distribution_assignment_id', '=', 'a.id')
            ->whereIn('m.meeting_id', $meetings->pluck('id'))
            ->where('a.kind', '!=', DistributionKind::Pickup->value)
            ->where('a.status', '!=', DistributionStatus::Cancelled->value)
            ->whereNotIn('u.status', [DistributionUnitStatus::Removed->value, DistributionUnitStatus::NotFound->value, DistributionUnitStatus::Rejected->value])
            ->groupBy('m.meeting_id')
            ->selectRaw('m.meeting_id, count(*) as allocated, sum(u.status = ?) as distributed', [DistributionUnitStatus::Scanned->value])
            ->get()->keyBy('meeting_id');

        return $meetings->mapWithKeys(fn ($m) => [$m->id => isset($rows[$m->id])
            ? ['allocated' => (int) $rows[$m->id]->allocated, 'distributed' => (int) $rows[$m->id]->distributed]
            : null])->all();
    }
}
