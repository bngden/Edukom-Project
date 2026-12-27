<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LeaveRejectionReasonIndexRequest;
use App\Http\Requests\Api\V1\StoreDeviceReferenceRequest;
use App\Http\Requests\Api\V1\UpdateDeviceReferenceRequest;
use App\Http\Resources\V1\DeviceReferenceResource;
use App\Models\DeviceReferenceItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Daftar Rujukan Perangkat (Admin)
 *
 * `kind`: `device-types` atau `issue-categories`. Hanya Admin; peran lain 403.
 */
class DeviceReferenceController extends Controller
{
    /**
     * Daftar butir
     *
     * `?status=active|inactive|all` (bawaan all) dan `?search=`. Urut `sort_order`, tanpa paginasi.
     */
    public function index(LeaveRejectionReasonIndexRequest $request, string $kind): AnonymousResourceCollection
    {
        return DeviceReferenceResource::collection(
            DeviceReferences::listing($this->kind($kind), $request->validated('status', 'all'), $request->validated('search')),
        );
    }

    /**
     * Tambah butir
     *
     * Nama unik per jenis tanpa membedakan huruf, 3–150 karakter. Awalan kode (jenis perangkat saja): 2–5 huruf kapital, unik per jenis, EDK terlarang, boleh kosong.
     */
    public function store(StoreDeviceReferenceRequest $request, string $kind): JsonResponse
    {
        return (new DeviceReferenceResource(DeviceReferences::create($request->kind(), $request->validated('name'), $request->validated('code_prefix'))))->response()->setStatusCode(201);
    }

    /**
     * Ubah nama, awalan kode, atau status kerusakan
     *
     * Ubah nama tanpa menyertakan code_prefix tidak menghapus awalan yang sudah ada.
     */
    public function update(UpdateDeviceReferenceRequest $request, DeviceReferenceItem $item): DeviceReferenceResource
    {
        return new DeviceReferenceResource(DeviceReferences::rename($item, $request->validated('name'), $request->validated('is_damage'), $request->validated('code_prefix', '')));
    }

    /**
     * Nonaktifkan
     *
     * Tidak muncul pada pilihan baru; data lama tetap menampilkannya. Sudah nonaktif → 409.
     */
    public function deactivate(DeviceReferenceItem $item): Response
    {
        DeviceReferences::deactivate($item);

        return response()->noContent();
    }

    public function activate(DeviceReferenceItem $item): Response
    {
        DeviceReferences::activate($item);

        return response()->noContent();
    }

    /**
     * Hapus
     *
     * Hanya butir yang belum pernah dipakai; sudah dipakai → 409 `REFERENCE_IN_USE`.
     */
    public function destroy(DeviceReferenceItem $item): Response
    {
        DeviceReferences::delete($item);

        return response()->noContent();
    }

    private function kind(string $slug): DeviceReferenceKind
    {
        return collect(DeviceReferenceKind::cases())->first(fn (DeviceReferenceKind $k) => $k->apiSlug() === $slug) ?? abort(404);
    }
}
