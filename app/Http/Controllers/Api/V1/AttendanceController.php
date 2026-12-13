<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\Attendances;
use App\Domain\Attendance\AttendanceValidation;
use App\Enums\AttendanceStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BulkDecideAttendanceRequest;
use App\Http\Requests\Api\V1\DecideAttendanceRequest;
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

    /**
     * Sahkan otomatis
     *
     * Mengesahkan presensi Menunggu yang lengkap, sesuai jadwal, terlambat dalam toleransi, dan tidak bertentangan dengan izin.
     * Penyaring sama dengan daftar; terlambat melebihi toleransi menjadi Perlu Klarifikasi.
     */
    public function autoValidate(ListAttendancesRequest $request): JsonResponse
    {
        return response()->json(['data' => AttendanceValidation::run($request->validated())]);
    }

    /**
     * Putuskan satu presensi
     *
     * `valid` atau `invalid` dengan `note` wajib. `expected_status` (opsional) menolak dengan 409 bila status sudah berubah.
     */
    public function decide(DecideAttendanceRequest $request, Attendance $attendance): JsonResponse
    {
        $d = $request->validated();
        $a = AttendanceValidation::decide($attendance, $d['decision'], $d['note'], $d['expected_status'] ?? null);

        return response()->json(['data' => ['id' => $a->id, 'status' => $a->status->value, 'status_label' => $a->status->label(), 'status_note' => $a->status_note]]);
    }

    /**
     * Pengesahan massal
     *
     * Hanya presensi berstatus Menunggu, Perlu Klarifikasi atau Tidak Hadir yang diproses; sisanya dilaporkan di `skipped`.
     */
    public function bulkDecide(BulkDecideAttendanceRequest $request): JsonResponse
    {
        $d = $request->validated();
        $done = [];
        $skipped = [];
        foreach (Attendance::query()->whereIn('id', $d['ids'])->get() as $a) {
            if (! in_array($a->status, [AttendanceStatus::Pending, AttendanceStatus::NeedsClarification, AttendanceStatus::Absent], true) || ($a->status === AttendanceStatus::NeedsClarification && blank($a->late_reason))) {
                $skipped[] = $a->id;

                continue;
            }
            try {
                AttendanceValidation::decide($a, $d['decision'], $d['note'], $a->status->value);
                $done[] = $a->id;
            } catch (ApiException) {
                $skipped[] = $a->id; // periode terkunci atau status berubah
            }
        }

        return response()->json(['data' => ['decided' => $done, 'skipped' => array_values(array_unique([...$skipped, ...array_diff($d['ids'], $done, $skipped)]))]]);
    }
}
