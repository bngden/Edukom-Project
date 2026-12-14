<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Procurement\ProcurementDecisions;
use App\Enums\ProcurementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApproveProcurementRequest;
use App\Http\Requests\Api\V1\ListOwnerProcurementRequest;
use App\Http\Requests\Api\V1\ProcurementReasonRequest;
use App\Http\Resources\V1\ProcurementRequestResource;
use App\Models\ProcurementRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Keputusan Pengadaan Aset (Owner)
 *
 * Hanya Owner; peran lain 403. Pengajuan dibuat Admin (AD-29).
 */
class OwnerProcurementController extends Controller
{
    /**
     * Daftar pengajuan
     *
     * Yang menunggu keputusan tampil lebih dulu. Filter `status` (submitted, approved, rejected). Pengajuan yang dibatalkan Admin tidak tampil. 25 per halaman.
     */
    public function index(ListOwnerProcurementRequest $request): AnonymousResourceCollection
    {
        return ProcurementRequestResource::collection(ProcurementDecisions::query($request->validated())->paginate(25));
    }

    /**
     * Detail pengajuan
     *
     * Memuat item, lampiran, keputusan, dan perkembangan penerimaan (`receipt`, hanya untuk yang disetujui). Pengajuan dibatalkan → 404.
     */
    public function show(ProcurementRequest $procurementRequest): ProcurementRequestResource
    {
        return new ProcurementRequestResource($this->visible($procurementRequest)->load('items.type:id,name', 'attachments'));
    }

    /**
     * Setujui
     *
     * `items` memuat seluruh item: `id`, `approved_quantity` (0 sampai jumlah diajukan), `specification` (wajib bila > 0), `estimated_budget` (Rupiah, opsional). Minimal satu item > 0. Sudah diputuskan → 409 `REQUEST_NOT_OPEN`.
     */
    public function approve(ApproveProcurementRequest $request, ProcurementRequest $procurementRequest): ProcurementRequestResource
    {
        return new ProcurementRequestResource(ProcurementDecisions::approve($this->visible($procurementRequest), $request->validated()));
    }

    /**
     * Tolak
     *
     * Final; `reason` wajib. Admin membuat pengajuan baru atau menyalin yang ditolak.
     */
    public function reject(ProcurementReasonRequest $request, ProcurementRequest $procurementRequest): ProcurementRequestResource
    {
        return new ProcurementRequestResource(ProcurementDecisions::reject($this->visible($procurementRequest), $request->validated('reason')));
    }

    /**
     * Batalkan keputusan
     *
     * `reason` wajib. Pengajuan kembali Diajukan. Perangkat sudah diterima → 409 `ALREADY_RECEIVED`; yang ditolak sudah disalin → 409 `ALREADY_COPIED`.
     */
    public function revoke(ProcurementReasonRequest $request, ProcurementRequest $procurementRequest): ProcurementRequestResource
    {
        return new ProcurementRequestResource(ProcurementDecisions::revoke($this->visible($procurementRequest), $request->validated('reason')));
    }

    /**
     * Unduh lampiran
     */
    public function attachment(ProcurementRequest $procurementRequest, int $attachment): StreamedResponse
    {
        $file = $this->visible($procurementRequest)->attachments()->findOrFail($attachment);
        abort_unless(Storage::exists($file->file_path), 404);

        return Storage::download($file->file_path, $file->original_name);
    }

    private function visible(ProcurementRequest $request): ProcurementRequest
    {
        abort_if($request->status === ProcurementStatus::Cancelled, 404);

        return $request;
    }
}
