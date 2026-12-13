<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorAssessments;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TentorAssessmentRequest;
use App\Models\Meeting;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Tentor — Nilai dan portofolio
 */
class TentorAssessmentController extends Controller
{
    /**
     * Kegiatan penilaian, siswa sasaran, dan nilai saya (kosong dibedakan dari 0)
     */
    public function show(Request $request, string $meeting): JsonResponse
    {
        [$tutor, $m] = self::scope($request, $meeting);

        return response()->json(['data' => TutorAssessments::show($m, $tutor)]);
    }

    /**
     * Simpan nilai satu kegiatan. Setelah laporan dikirim `reason` wajib (422); setelah terverifikasi 409 `REPORT_LOCKED`.
     */
    public function save(TentorAssessmentRequest $request, string $meeting): JsonResponse
    {
        [$tutor, $m] = self::scope($request, $meeting);
        $v = $request->validated();
        TutorAssessments::save($m, $tutor, (int) $v['activity_id'], $v['entries'], $v['reason'] ?? null);

        return response()->json(['data' => TutorAssessments::show($m, $tutor)]);
    }

    /**
     * Unggah portofolio seorang siswa (aturan berkas AD-38)
     */
    public function upload(Request $request, string $meeting, string $activity, string $student): JsonResponse
    {
        abort_unless(ctype_digit($activity) && ctype_digit($student), 404);
        [$tutor, $m] = self::scope($request, $meeting);
        $request->validate(['file' => ['required', 'file'], 'reason' => ['nullable', 'string', 'max:500']]);
        TutorAssessments::uploadPortfolio($m, $tutor, (int) $activity, (int) $student, $request->file('file'), $request->input('reason'));

        return response()->json(['data' => TutorAssessments::show($m, $tutor)], 201);
    }

    /**
     * Unduh portofolio saya
     */
    public function download(Request $request, string $meeting, string $activity, string $student): StreamedResponse
    {
        abort_unless(ctype_digit($activity) && ctype_digit($student), 404);
        [$tutor, $m] = self::scope($request, $meeting);
        $e = TutorAssessments::portfolio($m, $tutor, (int) $activity, (int) $student);

        return Storage::download($e->portfolio_path, $e->portfolio_name);
    }

    /** @return array{0: Tutor, 1: Meeting} */
    private static function scope(Request $request, string $meeting): array
    {
        abort_unless(ctype_digit($meeting), 404);
        $tutor = CurrentTutor::for($request->user());

        return [$tutor, CurrentTutor::meeting($tutor, $meeting)];
    }
}
