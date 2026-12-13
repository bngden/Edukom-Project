<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Inventory\TutorDevices;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Tentor — Kendala perangkat
 */
class TentorDeviceIssueController extends Controller
{
    /**
     * Kenali perangkat dari kode aset (isi label QR)
     *
     * `code` = kode aset. Hanya perangkat di sekolah tempat Tentor bertugas; selain itu 404.
     */
    public function lookup(Request $request): JsonResponse
    {
        $code = (string) $request->validate(['code' => ['required', 'string', 'max:60']], [], ['code' => 'kode aset'])['code'];

        return response()->json(['data' => TutorDevices::lookup(self::tutor($request), $code)]);
    }

    /**
     * Laporan kendala saya
     */
    public function index(Request $request): JsonResponse
    {
        self::tutor($request);

        return response()->json(['data' => TutorDevices::mine($request->user())]);
    }

    /**
     * Kirim laporan kendala
     *
     * `device_id`, `category_id`, `description`, `photo` (JPG/PNG maks. 5 MB; wajib). Kategori kerusakan langsung menandai perangkat Rusak.
     */
    public function store(Request $request): JsonResponse
    {
        $tutor = self::tutor($request);
        $d = $request->validate([
            'device_id' => ['required', 'integer'], 'category_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:2000'], 'photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], ['photo.required' => 'Foto perangkat wajib dilampirkan.', 'photo.mimes' => 'Foto harus JPG atau PNG.', 'photo.max' => 'Foto maksimal 5 MB.'],
            ['device_id' => 'perangkat', 'category_id' => 'kategori', 'description' => 'uraian', 'photo' => 'foto']);

        return response()->json(['data' => TutorDevices::report($tutor, $request->user(), collect($d)->except('photo')->all(), $request->file('photo'))], 201);
    }

    private static function tutor(Request $request): Tutor
    {
        abort_unless($request->user()?->role === Role::Tentor, 403);

        return CurrentTutor::for($request->user());
    }
}
