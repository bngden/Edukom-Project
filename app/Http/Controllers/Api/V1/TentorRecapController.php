<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorRecap;
use App\Enums\Role;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @group Tentor — Rekap administrasi
 */
class TentorRecapController extends Controller
{
    /**
     * Rekap administrasi pribadi
     *
     * Query: `academic_year` (mis. 2026/2027), `semester` (odd|even), `month` (YYYY-MM, opsional).
     */
    public function show(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === Role::Tentor, 403);

        return response()->json(['data' => self::build($request)]);
    }

    /** @return array<string, mixed> */
    public static function build(Request $request): array
    {
        $d = $request->validate(['academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'], 'semester' => ['required', Rule::enum(Semester::class)], 'month' => ['nullable', 'date_format:Y-m']]);

        return TutorRecap::for(CurrentTutor::for($request->user()), $d['academic_year'], Semester::from($d['semester']), $d['month'] ?? null);
    }
}
