<?php

namespace App\Domain\Readiness;

use Illuminate\Support\Collection;

/**
 * Pengganti sampai inventaris dan distribusi perangkat (AD-30/31, TA3.2) ada: semua Pertemuan Tidak Diketahui (D8).
 */
class NullDeviceCounts implements DeviceCounts
{
    public function forMeetings(Collection $meetings): array
    {
        return $meetings->mapWithKeys(fn ($m) => [$m->id => null])->all();
    }
}
