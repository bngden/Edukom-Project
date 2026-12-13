<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Program\ProgramTargets;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProgramTargetRequest;
use App\Models\School;
use Illuminate\Http\JsonResponse;

/**
 * @group Program Pembelajaran
 */
class ProgramTargetController extends Controller
{
    /**
     * Pemantauan target program
     *
     * Per kelompok × program pada kesepakatan versi terbaru sekolah di satu semester: `target`, `published`
     * (Pertemuan Terbit; Dibatalkan tidak dihitung), `completed` (Pertemuan dengan laporan Terlaksana dari tentor, TN-07),
     * `shortfall`, dan `unmet` (Target Belum Terpenuhi bila Terbit kurang dari target) (AC-AD-03.4, 03.5).
     */
    public function index(ProgramTargetRequest $request, School $school): JsonResponse
    {
        $result = ProgramTargets::forSchool($school, $request->validated('academic_year'), Semester::from($request->validated('semester')));

        return response()->json(['data' => [
            'academic_year' => $request->validated('academic_year'),
            'semester' => $request->validated('semester'),
            'agreement_id' => $result['agreement']?->id,
            'schedule' => $result['schedule'],
            'rows' => $result['rows'],
            'unmet_count' => $result['unmet_count'],
        ]]);
    }
}
