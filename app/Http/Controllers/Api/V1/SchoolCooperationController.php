<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\School\SchoolCooperations;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelSchoolCooperationRequest;
use App\Http\Requests\Api\V1\StoreSchoolCooperationRequest;
use App\Http\Requests\Api\V1\StoreSchoolMouRequest;
use App\Http\Requests\Api\V1\UpdateSchoolCooperationRequest;
use App\Http\Resources\V1\SchoolCooperationResource;
use App\Http\Resources\V1\SchoolMouResource;
use App\Models\School;
use App\Models\SchoolCooperation;
use App\Models\SchoolCooperationMou;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Kerja Sama Sekolah
 *
 * Catatan kerja sama per periode dan versi berkas MoU (AD-01). Admin mengelola; Owner melihat.
 */
class SchoolCooperationController extends Controller
{
    /**
     * Daftar kerja sama satu sekolah
     *
     * Urut tanggal mulai terbaru. Status dihitung dari tanggal (AC-AD-01.6).
     */
    public function index(School $school): AnonymousResourceCollection
    {
        return SchoolCooperationResource::collection(
            $school->cooperations()->with('mous.uploader')->get(),
        );
    }

    /**
     * Tambah catatan kerja sama
     *
     * Catatan lama tidak diubah (AC-AD-01.5). Tanggal tidak boleh beririsan dengan periode lain
     * pada sekolah yang sama; bila beririsan → 409 `COOPERATION_OVERLAP`. Berkas MoU opsional.
     */
    public function store(StoreSchoolCooperationRequest $request, School $school): JsonResponse
    {
        $data = $request->safe()->except(['mou', 'mou_note']);

        $cooperation = SchoolCooperations::create(
            $school,
            $data,
            $request->file('mou'),
            $request->validated('mou_note'),
        );

        return (new SchoolCooperationResource($cooperation->load('mous')))->response()->setStatusCode(201);
    }

    /**
     * Ubah catatan kerja sama
     *
     * Kerja sama yang sudah dibatalkan tidak dapat diubah (409).
     */
    public function update(UpdateSchoolCooperationRequest $request, School $school, SchoolCooperation $cooperation): SchoolCooperationResource
    {
        return new SchoolCooperationResource(
            SchoolCooperations::update($cooperation, $request->validated())->load('mous'),
        );
    }

    /**
     * Batalkan kerja sama
     *
     * Alasan wajib (AC-AD-01.6). Catatan tetap tersimpan.
     */
    public function cancel(CancelSchoolCooperationRequest $request, School $school, SchoolCooperation $cooperation): SchoolCooperationResource
    {
        SchoolCooperations::cancel($cooperation, (string) $request->validated('reason'));

        return new SchoolCooperationResource($cooperation->refresh()->load('mous'));
    }

    /**
     * Unggah pembaruan MoU
     *
     * Disimpan sebagai versi baru; versi lama tetap dapat dibuka (AC-AD-01.7).
     */
    public function storeMou(StoreSchoolMouRequest $request, School $school, SchoolCooperation $cooperation): JsonResponse
    {
        $mou = SchoolCooperations::addMou(
            $cooperation,
            $request->file('mou'),
            $request->validated('note'),
        );

        return (new SchoolMouResource($mou))->response()->setStatusCode(201);
    }

    /**
     * Unduh satu versi MoU
     */
    public function downloadMou(School $school, SchoolCooperation $cooperation, SchoolCooperationMou $mou): StreamedResponse
    {
        abort_unless($mou->school_cooperation_id === $cooperation->id, 404);
        abort_unless(Storage::exists($mou->file_path), 404);

        return Storage::download($mou->file_path, $mou->original_name);
    }
}
