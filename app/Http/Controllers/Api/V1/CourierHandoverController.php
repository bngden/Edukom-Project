<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Distribution\Handovers;
use App\Enums\DistributionUnitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Courier\DeliveryRequest;
use App\Http\Requests\Courier\ScanRequest;
use App\Models\DistributionAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * @group Serah Terima Pengantaran (Kurir)
 *
 * Pindai unit dan kirim bukti serah terima pengantaran (KR-02).
 */
class CourierHandoverController extends Controller
{
    /**
     * Periksa satu unit
     *
     * Mencocokkan kode aset (atau isi QR) dengan daftar tugas. Unit di luar daftar, sudah diserahkan, atau tidak berstatus Tersedia
     * ditolak (422, kode `NOT_IN_ASSIGNMENT`, `ALREADY_SCANNED`, `DEVICE_NOT_AVAILABLE`) dan Admin diberi tahu.
     */
    public function scan(ScanRequest $request, DistributionAssignment $distributionAssignment): JsonResponse
    {
        Gate::authorize('view', $distributionAssignment);
        $r = Handovers::checkScan($distributionAssignment, $request->user(), $request->validated('code'), (string) $request->validated('method', 'qr'));

        return response()->json(['data' => ['code' => $r['device']->asset_code, 'type' => $r['device']->type?->name, 'label' => trim($r['device']->brand.' '.$r['device']->model_name)]]);
    }

    /**
     * Kirim serah terima
     *
     * Multipart: foto (kamera), koordinat + ketelitian saat foto, penerima, `client_token` (idempoten), dan `scans[]`.
     */
    public function deliver(DeliveryRequest $request, DistributionAssignment $distributionAssignment): JsonResponse
    {
        Gate::authorize('view', $distributionAssignment);
        $v = $request->validated();
        $a = Handovers::confirmDelivery($distributionAssignment, $request->user(), $v['scans'], $request->file('photo'),
            ['lat' => (float) $v['latitude'], 'lng' => (float) $v['longitude'], 'accuracy' => (float) $v['accuracy']],
            ['name' => $v['recipient_name'], 'role' => $v['recipient_role'] ?? null], $v['client_token'],
            ['user_agent' => mb_substr((string) $request->userAgent(), 0, 250), 'ip' => $request->ip()]);

        return response()->json(['data' => ['status' => $a->status->value, 'status_label' => $a->status->label(), 'completed' => $a->status->value === 'completed',
            'delivered' => $a->units->where('status', DistributionUnitStatus::Scanned)->count(), 'total' => $a->units->where('status', '!=', DistributionUnitStatus::Removed)->count()]]);
    }
}
