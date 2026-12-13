<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Replacement\SubstituteInbox;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Tentor — Permintaan pengganti
 */
class TentorSubstituteRequestController extends Controller
{
    /**
     * Permintaan menjadi pengganti untuk saya (sekolah, kelompok, tanggal, jam, perkiraan transport)
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => SubstituteInbox::list(self::tutor($request))]);
    }

    /**
     * Terima atau tolak satu Pertemuan
     *
     * `accept` true/false; penolakan wajib `rejection_reason_id` dari daftar baku. 409 `REQUEST_CLOSED`, `ACCEPTED_CONFLICT`.
     */
    public function respond(Request $request, string $item): JsonResponse
    {
        $tutor = self::tutor($request);
        $d = $request->validate(['accept' => ['required', 'boolean'], 'rejection_reason_id' => ['nullable', 'integer'], 'note' => ['nullable', 'string', 'max:500']]);
        $i = SubstituteInbox::respond(self::item($tutor, $item), (bool) $d['accept'], $d['rejection_reason_id'] ?? null, $d['note'] ?? null);

        return response()->json(['data' => SubstituteInbox::resource($i, $tutor)]);
    }

    /**
     * Batalkan kesediaan sebelum Admin mengesahkan
     */
    public function withdraw(Request $request, string $item): JsonResponse
    {
        $tutor = self::tutor($request);

        return response()->json(['data' => SubstituteInbox::resource(SubstituteInbox::withdraw(self::item($tutor, $item)), $tutor)]);
    }

    private static function tutor(Request $request): Tutor
    {
        abort_unless($request->user()?->role === Role::Tentor, 403);

        return CurrentTutor::for($request->user());
    }

    private static function item(Tutor $tutor, string $id): SubstituteRequestItem
    {
        abort_unless(ctype_digit($id), 404);

        return SubstituteInbox::own($tutor, $id);
    }
}
