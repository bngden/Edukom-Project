<?php

namespace App\Http\Controllers\Web\Kurir;

use App\Domain\Distribution\Handovers;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\V1\CourierHandoverController;
use App\Http\Controllers\Api\V1\CourierPickupController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Courier\NotFoundRequest;
use App\Http\Requests\Courier\PickupRequest;
use App\Http\Requests\Courier\ScanRequest;
use App\Models\DistributionAssignment;
use App\Models\DistributionAssignmentUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Layar penjemputan (KR-03). Memakai logika yang sama dengan API; galat bisnis dikembalikan sebagai JSON.
 */
class PenjemputanController extends Controller
{
    public function show(Request $request, DistributionAssignment $distributionAssignment): View
    {
        Gate::authorize('view', $distributionAssignment);
        abort_unless(Handovers::canPickUp($distributionAssignment), 404);

        return view('kurir.penjemputan', [
            'a' => $distributionAssignment->load('school:id,name,latitude,longitude,geofence_radius_m'),
            'units' => Handovers::units($distributionAssignment),
        ]);
    }

    public function scan(ScanRequest $request, DistributionAssignment $distributionAssignment, CourierHandoverController $api): JsonResponse
    {
        return $this->json(fn () => $api->scan($request, $distributionAssignment));
    }

    public function pickup(PickupRequest $request, DistributionAssignment $distributionAssignment, CourierPickupController $api): JsonResponse
    {
        return $this->json(fn () => $api->pickup($request, $distributionAssignment));
    }

    public function notFound(NotFoundRequest $request, DistributionAssignment $distributionAssignment, DistributionAssignmentUnit $unit, CourierPickupController $api): JsonResponse
    {
        return $this->json(fn () => $api->notFound($request, $distributionAssignment, $unit));
    }

    public function finish(DistributionAssignment $distributionAssignment, CourierPickupController $api): JsonResponse
    {
        return $this->json(fn () => $api->finish($distributionAssignment));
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
