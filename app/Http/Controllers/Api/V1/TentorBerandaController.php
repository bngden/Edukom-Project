<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorHome;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TentorBerandaController extends Controller
{
    /**
     * Beranda Tentor
     *
     * Pertemuan hari ini dan pekerjaan tertunda milik tentor yang sedang masuk.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $tutor = CurrentTutor::for($request->user());

        return response()->json(['data' => ['tutor' => ['id' => $tutor->id, 'code' => $tutor->code, 'name' => $tutor->name]] + TutorHome::for($request->user(), $tutor, today())]);
    }
}
