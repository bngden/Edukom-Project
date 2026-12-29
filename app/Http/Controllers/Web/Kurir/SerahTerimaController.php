<?php

namespace App\Http\Controllers\Web\Kurir;

use App\Domain\Distribution\Handovers;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\V1\CourierHandoverController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Courier\DeliveryRequest;
use App\Http\Requests\Courier\ScanRequest;
use App\Models\DistributionAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Layar serah terima pengantaran (KR-02). Halaman ini memakai logika yang sama dengan API; galat bisnis dikembalikan
 * sebagai JSON agar layar dapat menampilkan alasan tanpa memuat ulang.
 */
class SerahTerimaController extends Controller
{
    public function show(Request $request, DistributionAssignment $distributionAssignment): View
    {
        Gate::authorize('view', $distributionAssignment);
        abort_unless(Handovers::canHandOver($distributionAssignment), 404);

        return view('kurir.serah-terima', [
            'a' => $distributionAssignment->load('school:id,name,latitude,longitude,geofence_radius_m'),
            'units' => Handovers::units($distributionAssignment),
        ]);
    }

    public function scan(ScanRequest $request, DistributionAssignment $distributionAssignment, CourierHandoverController $api): JsonResponse
    {
        return $this->json(fn () => $api->scan($request, $distributionAssignment));
    }

    public function deliver(DeliveryRequest $request, DistributionAssignment $distributionAssignment, CourierHandoverController $api): JsonResponse
    {
        return $this->json(fn () => $api->deliver($request, $distributionAssignment));
    }

    private function json(callable $run): JsonResponse
    {
        try {
            return $run();
        } catch (ApiException $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => $e->errorCode, 'errors' => $e->errors], $e->status);
        }
    }
}
