<?php

namespace App\Http\Controllers\Web\Owner;

use App\Domain\Inventory\DeviceLabels;
use App\Domain\Owner\AssetDashboard;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Http\Controllers\Api\V1\LeaveRecapController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListDevicesRequest;
use App\Models\Device;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pemantauan aset dan perangkat, hanya baca (OW-11).
 */
class AsetController extends Controller
{
    public function index(ListDevicesRequest $request): View
    {
        $filters = $request->validated();

        return view('owner.aset.index', [
            's' => AssetDashboard::summary(),
            'devices' => AssetDashboard::devices($filters)->paginate(25)->withQueryString(),
            'filters' => $filters + ['search' => null, 'device_type_id' => null, 'status' => null, 'location' => null],
            'types' => DeviceReferences::options(DeviceReferenceKind::DeviceType),
            'statuses' => DeviceStatus::cases(),
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function unit(Device $device): View
    {
        return view('owner.aset.unit', AssetDashboard::unit($device) + ['qr' => DeviceLabels::svg($device->asset_code)]);
    }

    /** Pindai QR atau ketik kode aset: arahkan ke profil unit. */
    public function find(Request $request): RedirectResponse
    {
        $code = trim((string) $request->query('code'));
        $device = $code === '' ? null : Device::query()->where('asset_code', $code)->first();

        return $device ? to_route('owner.aset.unit', $device) : to_route('owner.aset')->withErrors(['code' => 'Perangkat dengan kode itu tidak ditemukan.']);
    }

    public function export(ListDevicesRequest $request): StreamedResponse
    {
        return LeaveRecapController::csv(AssetDashboard::export($request->validated(), (string) $request->user()->name), 'aset-perangkat');
    }
}
