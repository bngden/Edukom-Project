<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\AttendanceCheckIns;
use App\Domain\Tutor\CurrentTutor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TentorCheckInRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Tentor — Presensi
 *
 * Presensi masuk dan pulang oleh tentor yang sedang masuk. Waktu resmi = jam server.
 */
class TentorPresensiController extends Controller
{
    /**
     * Sesi hari ini
     */
    public function today(Request $request): JsonResponse
    {
        return response()->json(['data' => AttendanceCheckIns::today(CurrentTutor::for($request->user()))]);
    }

    /**
     * Presensi masuk
     *
     * Ditolak di luar area sekolah (jarak ditampilkan), di luar rentang waktu, ketelitian buruk, sesi batal/libur, atau ganda.
     */
    public function checkIn(TentorCheckInRequest $request, string $meeting): JsonResponse
    {
        $tutor = CurrentTutor::for($request->user());

        return response()->json(['data' => AttendanceCheckIns::checkIn(self::meeting($tutor, $meeting), $tutor, $request->fix())], 201);
    }

    /**
     * Presensi pulang
     */
    public function checkOut(TentorCheckInRequest $request, string $meeting): JsonResponse
    {
        $tutor = CurrentTutor::for($request->user());

        return response()->json(['data' => AttendanceCheckIns::checkOut(self::meeting($tutor, $meeting), $tutor, $request->fix())]);
    }

    /**
     * Pulang sesi sebelumnya sekaligus masuk sesi berikutnya (sekolah dan hari sama)
     */
    public function checkOutAndIn(TentorCheckInRequest $request): JsonResponse
    {
        $request->validate(['from_meeting_id' => ['required', 'integer'], 'to_meeting_id' => ['required', 'integer', 'different:from_meeting_id']]);
        $tutor = CurrentTutor::for($request->user());

        return response()->json(['data' => AttendanceCheckIns::checkOutAndIn(self::meeting($tutor, (string) $request->input('from_meeting_id')), self::meeting($tutor, (string) $request->input('to_meeting_id')), $tutor, $request->fix())], 201);
    }

    /**
     * Riwayat presensi saya
     */
    public function history(Request $request): JsonResponse
    {
        return response()->json(['data' => AttendanceCheckIns::history(CurrentTutor::for($request->user()))->values()]);
    }

    private static function meeting($tutor, string $id)
    {
        abort_unless(ctype_digit($id), 404);

        return AttendanceCheckIns::find($tutor, (int) $id);
    }
}
