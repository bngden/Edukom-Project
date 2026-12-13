<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\Attendances;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListAttendancesRequest;
use App\Models\Attendance;
use Illuminate\Http\JsonResponse;

/**
 * @group Admin — Presensi
 */
class AttendanceController extends Controller
{
    /**
     * Presensi harian
     *
     * Penyaring: `date`/`to` (tanggal Pertemuan, bawaan hari ini), `school_id`, `tutor_id`, `status`, `flag`.
     */
    public function index(ListAttendancesRequest $request): JsonResponse
    {
        $rows = Attendances::rows($request->validated());

        return response()->json(['data' => $rows, 'meta' => ['flags' => Attendances::FLAGS, 'total' => $rows->count()]]);
    }

    /**
     * Catatan percobaan presensi
     *
     * Termasuk percobaan yang ditolak beserta alasannya.
     */
    public function attempts(Attendance $attendance): JsonResponse
    {
        return response()->json(['data' => Attendances::attempts($attendance)->map(fn ($t) => ['id' => $t->id, 'type' => $t->type, 'attempted_at' => $t->attempted_at->toIso8601String(),
            'accepted' => $t->accepted, 'reject_reason' => $t->reject_reason, 'accuracy_meters' => $t->accuracy_meters, 'distance_meters' => $t->distance_meters])->values()]);
    }
}
