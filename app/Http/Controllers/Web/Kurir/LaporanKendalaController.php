<?php

namespace App\Http\Controllers\Web\Kurir;

use App\Domain\Inventory\DeviceProfiles;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\V1\CourierIssueController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Courier\StoreIssueRequest;
use App\Models\DeviceIssueReport;
use App\Models\DeviceReferenceItem;
use App\Models\DistributionAssignmentUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu "Laporkan Kendala" Kurir (KR-04): daftar laporan saya dan formulir baru. Pengiriman memakai logika API yang sama.
 */
class LaporanKendalaController extends Controller
{
    public function index(): View
    {
        $reports = DeviceIssueReport::query()->with(['device:id,asset_code,device_type_id', 'device.type:id,name', 'category:id,name,is_damage', 'school:id,name'])
            ->where('reporter_id', auth()->id())->latest('reported_at')->limit(50)->get();

        return view('kurir.laporan-kendala', ['reports' => $reports]);
    }

    public function create(Request $request): View
    {
        $raw = trim((string) $request->query('kode', ''));
        $device = $raw !== '' ? DeviceProfiles::find($raw) : null;

        return view('kurir.laporan-baru', [
            'raw' => $raw,
            'device' => $device?->load(['type:id,name', 'school:id,name']),
            'reportable' => $device && in_array($device->status, [DeviceStatus::Available, DeviceStatus::Distributed], true),
            'categories' => DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::IssueCategory)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'is_damage']),
            'unitId' => $request->integer('unit') ?: null,
            'backUrl' => ($unit = $request->integer('unit') ? DistributionAssignmentUnit::query()->whereHas('assignment', fn ($q) => $q->where('courier_id', $request->user()->id))->find($request->integer('unit')) : null)
                ? route('kurir.penjemputan', $unit->distribution_assignment_id) : route('kurir.laporan'),
        ]);
    }

    public function store(StoreIssueRequest $request, CourierIssueController $api): JsonResponse
    {
        try {
            return $api->store($request);
        } catch (ApiException $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => $e->errorCode, 'errors' => $e->errors], $e->status);
        }
    }
}
