<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Distribution\Handovers;
use App\Enums\DistributionStatus;
use App\Enums\DistributionUnitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Courier\NotFoundRequest;
use App\Http\Requests\Courier\PickupRequest;
use App\Models\DistributionAssignment;
use App\Models\DistributionAssignmentUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * @group Serah Terima Penjemputan (Kurir)
 *
 * Kirim bukti penjemputan, tandai unit Tidak Ditemukan, dan selesaikan tugas penjemputan (KR-03). Pemindaian unit memakai
 * `POST /courier/assignments/{id}/scans` yang sama dengan pengantaran.
 */
class CourierPickupController extends Controller
{
    /**
     * Kirim penjemputan
     *
     * Multipart: foto kondisi (kamera), koordinat + ketelitian saat foto, `client_token` (idempoten), dan `scans[]`.
     * Unit Terdistribusi menjadi Tersedia di kantor; unit Rusak/Perbaikan tetap pada statusnya dan hanya pindah ke kantor.
     */
    public function pickup(PickupRequest $request, DistributionAssignment $distributionAssignment): JsonResponse
    {
        Gate::authorize('view', $distributionAssignment);
        $v = $request->validated();
        $a = Handovers::confirmPickup($distributionAssignment, $request->user(), $v['scans'], $request->file('photo'),
            ['lat' => (float) $v['latitude'], 'lng' => (float) $v['longitude'], 'accuracy' => (float) $v['accuracy']], $v['client_token'],
            ['user_agent' => mb_substr((string) $request->userAgent(), 0, 250), 'ip' => $request->ip()]);

        return $this->summary($a);
    }

    /**
     * Tandai unit Tidak Ditemukan
     *
     * Alasan wajib. Status perangkat tidak berubah; Admin diberi tahu dan memutuskan Hilang atau tidak.
     */
    public function notFound(NotFoundRequest $request, DistributionAssignment $distributionAssignment, DistributionAssignmentUnit $item): JsonResponse
    {
        Gate::authorize('view', $distributionAssignment);
        $a = Handovers::markNotFound($distributionAssignment, $request->user(), $item, $request->validated('reason'),
            ['user_agent' => mb_substr((string) $request->userAgent(), 0, 250), 'ip' => $request->ip()]);

        return $this->summary($a);
    }

    /**
     * Selesaikan penjemputan
     *
     * Ditolak (409, kode `UNITS_PENDING`, daftar kode pada `errors.units`) selama masih ada unit belum dipindai atau ditandai.
     */
    public function finish(DistributionAssignment $distributionAssignment): JsonResponse
    {
        Gate::authorize('view', $distributionAssignment);

        return $this->summary(Handovers::finishPickup($distributionAssignment, request()->user()));
    }

    private function summary(DistributionAssignment $a): JsonResponse
    {
        $units = $a->units->where('status', '!=', DistributionUnitStatus::Removed);

        return response()->json(['data' => ['status' => $a->status->value, 'status_label' => $a->status->label(), 'completed' => $a->status === DistributionStatus::Completed,
            'picked_up' => $units->where('status', DistributionUnitStatus::Scanned)->count(), 'not_found' => $units->where('status', DistributionUnitStatus::NotFound)->count(),
            'pending' => $units->where('status', DistributionUnitStatus::Pending)->count(), 'total' => $units->count()]]);
    }
}
