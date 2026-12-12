<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Inventory\DeviceImport;
use App\Domain\Inventory\DeviceLabels;
use App\Domain\Inventory\Devices;
use App\Enums\DeviceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ChangeDeviceStatusRequest;
use App\Http\Requests\Api\V1\DeviceLabelsRequest;
use App\Http\Requests\Api\V1\ImportDevicesRequest;
use App\Http\Requests\Api\V1\ListDevicesRequest;
use App\Http\Requests\Api\V1\StoreDeviceRequest;
use App\Http\Requests\Api\V1\UpdateDeviceRequest;
use App\Http\Resources\V1\DeviceResource;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Inventaris Perangkat (Admin)
 *
 * Hanya Admin; peran lain 403. Perangkat tidak dihapus: nonaktifkan.
 */
class DeviceController extends Controller
{
    /**
     * Daftar perangkat
     *
     * Filter `search` (nomor seri, kode aset, merek, tipe), `device_type_id`, `status`, `location` (`office` atau id sekolah). 25 per halaman.
     */
    public function index(ListDevicesRequest $request): AnonymousResourceCollection
    {
        return DeviceResource::collection(Devices::query($request->validated())->paginate(25));
    }

    /**
     * Daftarkan perangkat
     *
     * Nomor seri wajib dan unik. `school_id` kosong = Kantor Edukom. Kode aset dibuat sistem (EDK-000001).
     */
    public function store(StoreDeviceRequest $request): JsonResponse
    {
        return (new DeviceResource(Devices::create($request->validated())->load(['type:id,name', 'school:id,name'])))->response()->setStatusCode(201);
    }

    public function show(Device $device): DeviceResource
    {
        return new DeviceResource($device->load(['type:id,name', 'school:id,name']));
    }

    /**
     * Ubah data perangkat
     *
     * Kode aset tidak dapat diubah. Perangkat nonaktif → 409 `DEVICE_INACTIVE`.
     */
    public function update(UpdateDeviceRequest $request, Device $device): DeviceResource
    {
        return new DeviceResource(Devices::update($device, $request->validated())->load(['type:id,name', 'school:id,name']));
    }

    /**
     * Ubah status
     *
     * Tersedia, Terdistribusi, Rusak, Perbaikan, atau Hilang. Nonaktif lewat `deactivate`.
     */
    public function status(ChangeDeviceStatusRequest $request, Device $device): DeviceResource
    {
        return new DeviceResource(Devices::changeStatus($device, DeviceStatus::from($request->validated('status')), $request->validated('note'))->load(['type:id,name', 'school:id,name']));
    }

    /**
     * Nonaktifkan
     *
     * Riwayat tetap ada. Perangkat Terdistribusi → 409 `DEVICE_DISTRIBUTED`.
     */
    public function deactivate(Device $device): DeviceResource
    {
        return new DeviceResource(Devices::deactivate($device)->load(['type:id,name', 'school:id,name']));
    }

    public function activate(Device $device): DeviceResource
    {
        return new DeviceResource(Devices::activate($device)->load(['type:id,name', 'school:id,name']));
    }

    /**
     * Unggah berkas perangkat (CSV)
     *
     * Baris benar tersimpan; baris bermasalah dilaporkan dengan nomor baris dan alasannya. Maks. 500 baris.
     */
    public function import(ImportDevicesRequest $request): JsonResponse
    {
        return response()->json(['data' => DeviceImport::run($request->file('file'))]);
    }

    /**
     * Unduh templat unggah perangkat
     */
    public function importTemplate(): Response
    {
        return response(DeviceImport::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-perangkat.csv"',
        ]);
    }

    /**
     * Label QR
     *
     * `ids[]` maks. 200. Mengembalikan kode aset dan QR (SVG) per perangkat; cetak ulang tidak mengubah kode aset.
     */
    public function labels(DeviceLabelsRequest $request): JsonResponse
    {
        return response()->json(['data' => DeviceLabels::forPrint($request->validated('ids'))->map(fn ($l) => [
            'id' => $l['device']->id, 'asset_code' => $l['device']->asset_code, 'qr_svg' => $l['svg'],
        ])->values()]);
    }
}
