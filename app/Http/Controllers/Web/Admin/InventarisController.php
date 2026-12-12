<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Inventory\DeviceImport;
use App\Domain\Inventory\DeviceLabels;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceCondition;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ChangeDeviceStatusRequest;
use App\Http\Requests\Api\V1\DeviceLabelsRequest;
use App\Http\Requests\Api\V1\ImportDevicesRequest;
use App\Http\Requests\Api\V1\ListDevicesRequest;
use App\Http\Requests\Api\V1\StoreDeviceRequest;
use App\Http\Requests\Api\V1\UpdateDeviceRequest;
use App\Models\Device;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Inventaris Perangkat dan Label QR (AD-30).
 */
class InventarisController extends Controller
{
    public function index(ListDevicesRequest $request): View
    {
        $filters = $request->validated();

        return view('admin.inventaris', [
            'devices' => Devices::query($filters)->paginate(25)->withQueryString(),
            'filters' => $filters + ['search' => null, 'device_type_id' => null, 'status' => null, 'location' => null],
            'types' => DeviceReferences::options(DeviceReferenceKind::DeviceType),
            'allTypes' => DeviceReferences::listing(DeviceReferenceKind::DeviceType),
            'statuses' => DeviceStatus::cases(),
            'settable' => DeviceStatus::settable(),
            'conditions' => DeviceCondition::cases(),
            'schools' => School::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        $device = Devices::create($request->validated());

        return to_route('admin.inventaris')->with('status', "Perangkat {$device->asset_code} didaftarkan.");
    }

    public function update(UpdateDeviceRequest $request, Device $device): RedirectResponse
    {
        Devices::update($device, $request->validated());

        return back()->with('status', "Perangkat {$device->asset_code} disimpan.");
    }

    public function status(ChangeDeviceStatusRequest $request, Device $device): RedirectResponse
    {
        Devices::changeStatus($device, DeviceStatus::from($request->validated('status')), $request->validated('note'));

        return back()->with('status', "Status {$device->asset_code} diubah.");
    }

    public function deactivate(Device $device): RedirectResponse
    {
        Devices::deactivate($device);

        return back()->with('status', "{$device->asset_code} dinonaktifkan. Riwayatnya tetap tersimpan.");
    }

    public function activate(Device $device): RedirectResponse
    {
        Devices::activate($device);

        return back()->with('status', "{$device->asset_code} diaktifkan kembali.");
    }

    public function import(ImportDevicesRequest $request): RedirectResponse
    {
        $result = DeviceImport::run($request->file('file'));

        return to_route('admin.inventaris')->with('importResult', [...$result, 'file' => $request->file('file')->getClientOriginalName()]);
    }

    public function importTemplate(): Response
    {
        return response(DeviceImport::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-perangkat.csv"',
        ]);
    }

    /**
     * Halaman cetak label: ?ids=1,2,3 (satu, banyak, atau cetak ulang).
     */
    public function labels(DeviceLabelsRequest $request): View
    {
        return view('admin.inventaris-label', ['labels' => DeviceLabels::forPrint($request->validated('ids'))]);
    }
}
