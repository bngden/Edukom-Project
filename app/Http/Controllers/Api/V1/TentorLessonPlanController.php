<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\LessonPlans;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TentorLessonPlanRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Tentor — Materi rencana
 */
class TentorLessonPlanController extends Controller
{
    /**
     * Materi rencana saya dan materi rekan (baca saja)
     */
    public function show(Request $request, string $meeting): JsonResponse
    {
        abort_unless(ctype_digit($meeting), 404);
        $tutor = CurrentTutor::for($request->user());

        return response()->json(['data' => LessonPlans::show(CurrentTutor::meeting($tutor, $meeting), $tutor)]);
    }

    /**
     * Simpan materi rencana saya (menambah versi)
     *
     * Terkunci bila laporan Pertemuan sudah dikirim (423). Tentor yang sudah digantikan mendapat 404.
     */
    public function update(TentorLessonPlanRequest $request, string $meeting): JsonResponse
    {
        abort_unless(ctype_digit($meeting), 404);
        $tutor = CurrentTutor::for($request->user());
        $m = CurrentTutor::meeting($tutor, $meeting);
        LessonPlans::save($m, $tutor, trim((string) $request->validated('content')));

        return response()->json(['data' => LessonPlans::show($m, $tutor)]);
    }
}
