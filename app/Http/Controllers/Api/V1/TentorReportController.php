<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reporting\TutorReports;
use App\Domain\Tutor\CurrentTutor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TentorReportRequest;
use App\Models\Meeting;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Tentor — Laporan Pertemuan
 */
class TentorReportController extends Controller
{
    /**
     * Formulir laporan: siswa, draf, laporan terakhir dan catatan Admin, riwayat versi, laporan rekan (baca saja)
     */
    public function show(Request $request, string $meeting): JsonResponse
    {
        [$tutor, $m] = self::scope($request, $meeting);

        return response()->json(['data' => TutorReports::form($m, $tutor)]);
    }

    /**
     * Simpan draf (autosave)
     */
    public function saveDraft(TentorReportRequest $request, string $meeting): JsonResponse
    {
        [$tutor, $m] = self::scope($request, $meeting);
        $d = TutorReports::saveDraft($m, $tutor, $request->validated());

        return response()->json(['data' => ['saved_at' => $d->saved_at->toIso8601String()]]);
    }

    /**
     * Kirim laporan (versi baru)
     *
     * 422 memuat daftar isian wajib yang kosong; 409 `ALL_ABSENT_CONFIRM` bila seluruh siswa Alpa tanpa `confirm_all_absent`;
     * 423 bila laporan sudah dikirim dan tidak diminta perbaikan.
     */
    public function submit(TentorReportRequest $request, string $meeting): JsonResponse
    {
        [$tutor, $m] = self::scope($request, $meeting);
        $r = TutorReports::submit($m, $tutor, $request->validated(), (bool) $request->boolean('confirm_all_absent'));

        return response()->json(['data' => ['version' => $r->version, 'status' => $r->status->value, 'late' => $r->is_late, 'no_attendance' => $r->no_attendance]], 201);
    }

    /**
     * Riwayat versi laporan saya beserta catatan Admin
     */
    public function history(Request $request, string $meeting): JsonResponse
    {
        [$tutor, $m] = self::scope($request, $meeting);

        return response()->json(['data' => TutorReports::form($m, $tutor)['history']]);
    }

    /** @return array{0: Tutor, 1: Meeting} */
    private static function scope(Request $request, string $meeting): array
    {
        abort_unless(ctype_digit($meeting), 404);
        $tutor = CurrentTutor::for($request->user());

        return [$tutor, CurrentTutor::meeting($tutor, $meeting)];
    }
}
