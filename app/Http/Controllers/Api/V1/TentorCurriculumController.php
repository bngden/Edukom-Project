<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Administration\CurriculumAttachments;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Tentor — Lampiran kurikulum
 */
class TentorCurriculumController extends Controller
{
    /**
     * Program sekolah yang saya ampu beserta versi lampiran kurikulumnya
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => CurriculumAttachments::list(self::tutor($request))]);
    }

    /**
     * Unggah lampiran kurikulum (versi baru bila sudah ada)
     *
     * `school_id`, `program_id`, `academic_year`, `file`. 403 bila program tidak diampu; 422 bila jenis/ukuran berkas tidak sesuai aturan berkas.
     */
    public function store(Request $request): JsonResponse
    {
        $tutor = self::tutor($request);
        $d = $request->validate(['school_id' => ['required', 'integer'], 'program_id' => ['required', 'integer'], 'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'], 'file' => ['required', 'file']],
            [], ['school_id' => 'sekolah', 'program_id' => 'program', 'academic_year' => 'tahun ajaran', 'file' => 'berkas']);
        $a = CurriculumAttachments::upload($tutor, (int) $d['school_id'], (int) $d['program_id'], $d['academic_year'], $request->file('file'), $request->user());

        return response()->json(['data' => ['id' => $a->id, 'version' => $a->version, 'file_name' => $a->original_name]], 201);
    }

    private static function tutor(Request $request): Tutor
    {
        abort_unless($request->user()?->role === Role::Tentor, 403);

        return CurrentTutor::for($request->user());
    }
}
