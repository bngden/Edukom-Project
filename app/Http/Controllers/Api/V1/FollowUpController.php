<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\FollowUp\FollowUps;
use App\Domain\FollowUp\FollowUpSync;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListFollowUpsRequest;
use App\Http\Requests\Api\V1\ResolveFollowUpRequest;
use App\Http\Resources\V1\FollowUpResource;
use App\Models\FollowUp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Daftar Tindak Lanjut (AD-15): penanda Perlu Ditinjau dan pemeriksaan laptop Belum Diperiksa.
 */
class FollowUpController extends Controller
{
    /**
     * Daftar tindak lanjut
     *
     * Mendesak dulu, lalu tanggal Pertemuan terdekat. Filter `status` (open bawaan, resolved, all), `type`,
     * `school_id`, `date_from`, `date_to` (tanggal Pertemuan). 25 per halaman.
     */
    public function index(ListFollowUpsRequest $request): AnonymousResourceCollection
    {
        $items = FollowUps::query($request->validated())
            ->with(['school:id,name', 'schedule:id,academic_year,semester', 'meeting:id,date,starts_at,ends_at,status', 'group:id,name', 'resolver:id,name'])
            ->paginate(25);

        return FollowUpResource::collection($items);
    }

    /**
     * Sinkronkan butir bersumber data
     *
     * Membuka butir siswa Belum Ditempatkan, target Pertemuan belum terpenuhi, pengingat tanggal tidak efektif, dan
     * Kasus Penggantian; butir yang kondisinya hilang selesai otomatis. Dijadwalkan tiap 15 menit; Admin dapat memicunya.
     */
    public function sync(): JsonResponse
    {
        return response()->json(['data' => FollowUpSync::run()]);
    }

    /**
     * Tandai selesai
     *
     * Catatan wajib (422). Butir yang sudah Selesai → 409 `FOLLOW_UP_RESOLVED`. Tidak mengubah jadwal.
     */
    public function resolve(ResolveFollowUpRequest $request, FollowUp $followUp): FollowUpResource
    {
        $item = FollowUps::resolve($followUp, $request->validated('note'))
            ->load(['school:id,name', 'schedule:id,academic_year,semester', 'meeting:id,date,starts_at,ends_at,status', 'group:id,name', 'resolver:id,name']);

        return new FollowUpResource($item);
    }
}
