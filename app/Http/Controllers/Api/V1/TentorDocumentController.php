<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Administration\TutorDocuments;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Tentor — Dokumen administrasi
 */
class TentorDocumentController extends Controller
{
    /**
     * Kewajiban dokumen aktif milik saya (jenis, periode, cakupan, tenggat, status terakhir, catatan, riwayat versi)
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => TutorDocuments::list(self::tutor($request))]);
    }

    /**
     * Unggah dokumen atau versi perbaikan
     *
     * `file` wajib; jenis berkas mengikuti jenis dokumen dan ukuran mengikuti aturan berkas (AD-38). 422 bila tidak sesuai, status kewajiban tidak berubah. 409 `ALREADY_VERIFIED`.
     */
    public function submit(Request $request, string $obligation): JsonResponse
    {
        $tutor = self::tutor($request);
        abort_unless(ctype_digit($obligation), 404);
        $o = TutorDocuments::own($tutor, $obligation);
        $request->validate(['file' => ['required', 'file']], [], ['file' => 'berkas']);

        return response()->json(['data' => TutorDocuments::resource(TutorDocuments::submit($o, $request->file('file')))], 201);
    }

    private static function tutor(Request $request): Tutor
    {
        abort_unless($request->user()?->role === Role::Tentor, 403);

        return CurrentTutor::for($request->user());
    }
}
