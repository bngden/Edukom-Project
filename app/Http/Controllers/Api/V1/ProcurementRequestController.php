<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Procurement\ProcurementRequests;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelProcurementRequest;
use App\Http\Requests\Api\V1\ListProcurementRequestsRequest;
use App\Http\Requests\Api\V1\ProcurementWarningsRequest;
use App\Http\Requests\Api\V1\StoreProcurementRequest;
use App\Http\Requests\Api\V1\UpdateProcurementRequest;
use App\Http\Resources\V1\ProcurementRequestResource;
use App\Models\ProcurementRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Pengajuan Pengadaan Aset (Admin)
 *
 * Hanya Admin; peran lain 403. Keputusan Owner ditangani modul Owner (OW-09).
 */
class ProcurementRequestController extends Controller
{
    /**
     * Daftar pengajuan
     *
     * Filter `status`, `device_type_id`, `from`, `to` (tanggal pengajuan). 25 per halaman.
     */
    public function index(ListProcurementRequestsRequest $request): AnonymousResourceCollection
    {
        return ProcurementRequestResource::collection(ProcurementRequests::query($request->validated())->paginate(25));
    }

    /**
     * Peringatan sebelum mengirim
     *
     * Stok tersedia di bawah batas minimum dan pengajuan serupa yang masih menunggu. Tidak menghalangi pengajuan.
     */
    public function warnings(ProcurementWarningsRequest $request): JsonResponse
    {
        return response()->json(['data' => ProcurementRequests::warnings($request->validated('device_type_ids'))]);
    }

    /**
     * Kirim pengajuan
     *
     * Berstatus Diajukan dengan nomor `PGD-xxxxxx`, diteruskan ke Owner. Respons memuat `warnings`. Lampiran: PDF/JPG/PNG, maks. 5 file @ 5 MB.
     */
    public function store(StoreProcurementRequest $request): JsonResponse
    {
        $created = ProcurementRequests::create($request->validated(), $request->file('attachments', []));
        $warnings = ProcurementRequests::warnings($created->items->pluck('device_type_id')->all(), $created->id);

        return (new ProcurementRequestResource($created))->additional(['warnings' => $warnings])->response()->setStatusCode(201);
    }

    public function show(ProcurementRequest $procurementRequest): ProcurementRequestResource
    {
        return new ProcurementRequestResource($procurementRequest->load('items.type:id,name', 'attachments'));
    }

    /**
     * Ubah pengajuan
     *
     * Hanya selama Diajukan; selain itu 409 `REQUEST_NOT_OPEN`. `items` mengganti seluruh kebutuhan.
     */
    public function update(UpdateProcurementRequest $request, ProcurementRequest $procurementRequest): ProcurementRequestResource
    {
        return new ProcurementRequestResource(ProcurementRequests::update($procurementRequest, $request->validated(), $request->file('attachments', [])));
    }

    /**
     * Batalkan pengajuan
     */
    public function cancel(CancelProcurementRequest $request, ProcurementRequest $procurementRequest): ProcurementRequestResource
    {
        return new ProcurementRequestResource(ProcurementRequests::cancel($procurementRequest, $request->validated('reason')));
    }

    /**
     * Salin pengajuan yang ditolak
     *
     * Membuat pengajuan baru; yang asal tidak berubah. Selain Ditolak → 409 `NOT_REJECTED`.
     */
    public function copy(ProcurementRequest $procurementRequest): JsonResponse
    {
        return (new ProcurementRequestResource(ProcurementRequests::copyRejected($procurementRequest)))->response()->setStatusCode(201);
    }

    /**
     * Unduh lampiran
     */
    public function attachment(ProcurementRequest $procurementRequest, int $attachment): StreamedResponse
    {
        $file = $procurementRequest->attachments()->findOrFail($attachment);
        abort_unless(Storage::exists($file->file_path), 404);

        return Storage::download($file->file_path, $file->original_name);
    }
}
