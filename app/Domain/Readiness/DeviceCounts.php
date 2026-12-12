<?php

namespace App\Domain\Readiness;

use App\Models\Meeting;
use Illuminate\Support\Collection;

/**
 * Sumber jumlah unit perangkat per Pertemuan: yang dialokasikan dan yang sudah terdistribusi (AD-30/31).
 * Sambungan ke inventaris dipasang saat TA3.2 dengan mengganti binding di AppServiceProvider.
 */
interface DeviceCounts
{
    /**
     * @param  Collection<int, Meeting>  $meetings
     * @return array<int, array{allocated: int, distributed: int}|null> id Pertemuan => jumlah; null = data pengantaran belum ada
     */
    public function forMeetings(Collection $meetings): array;
}
