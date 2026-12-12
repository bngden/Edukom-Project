<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Distribution\DistributionAssignments;
use App\Enums\DistributionKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AddDistributionUnitRequest;
use App\Http\Requests\Api\V1\ChangeCourierRequest;
use App\Http\Requests\Api\V1\DistributionReasonRequest;
use App\Http\Requests\Api\V1\EligibleDevicesRequest;
use App\Http\Requests\Api\V1\ListDistributionAssignmentsRequest;
use App\Http\Requests\Api\V1\StoreDistributionAssignmentRequest;
use App\Http\Requests\Api\V1\UpdateDistributionAssignmentRequest;
use App\Http\Resources\V1\DistributionAssignmentResource;
use App\Models\DistributionAssignment;
use App\Models\DistributionAssignmentUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Distribusi Perangkat (Admin)
 *
 * Penugasan Kurir (AD-31) dan pemantauan serah terima (AD-32). Hanya Admin; peran lain 403.
 */
class DistributionAssignmentController extends Controller
{
    /**
     * Daftar penugasan
     *
     * Filter `status`, `kind`, `school_id`, `courier_id`, `from`, `to` (tanggal tugas). 25 per halaman.
     */
    public function index(ListDistributionAssignmentsRequest $request): AnonymousResourceCollection
    {
        return DistributionAssignmentResource::collection(DistributionAssignments::query($request->validated())->paginate(25));
    }

    /**
     * Unit yang boleh dipilih
     *
     * Pengantaran: berstatus Tersedia dan tidak bertumpang tindih waktu. Penjemputan: Terdistribusi di sekolah itu.
     */
    public function eligibleDevices(EligibleDevicesRequest $request): JsonResponse
    {
        $devices = DistributionAssignments::eligibleDevices(DistributionKind::from($request->validated('kind')), (int) $request->validated('school_id'), $request->validated('meeting_ids') ?? []);

        return response()->json(['data' => $devices->map(fn ($d) => ['id' => $d->id, 'asset_code' => $d->asset_code, 'type' => $d->type?->name, 'brand' => $d->brand, 'model_name' => $d->model_name])->values()]);
    }

    /**
     * Buat penugasan
     */
    public function store(StoreDistributionAssignmentRequest $request): JsonResponse
    {
        return (new DistributionAssignmentResource(DistributionAssignments::create($request->validated())))->response()->setStatusCode(201);
    }

    /**
     * Pantau satu penugasan
     *
     * Tiap unit beserta waktu pindai, bukti foto, hasil pemeriksaan lokasi, dan status.
     */
    public function show(DistributionAssignment $distributionAssignment): DistributionAssignmentResource
    {
        return new DistributionAssignmentResource(DistributionAssignments::detail($distributionAssignment));
    }

    /**
     * Ubah penugasan (hanya Ditugaskan)
     */
    public function update(UpdateDistributionAssignmentRequest $request, DistributionAssignment $distributionAssignment): DistributionAssignmentResource
    {
        return new DistributionAssignmentResource(DistributionAssignments::update($distributionAssignment, $request->validated()));
    }

    /**
     * Ganti Kurir
     */
    public function changeCourier(ChangeCourierRequest $request, DistributionAssignment $distributionAssignment): DistributionAssignmentResource
    {
        return new DistributionAssignmentResource(DistributionAssignments::changeCourier($distributionAssignment, (int) $request->validated('courier_id'), $request->validated('reason')));
    }

    /**
     * Batalkan penugasan (hanya Ditugaskan; alasan wajib)
     */
    public function cancel(DistributionReasonRequest $request, DistributionAssignment $distributionAssignment): DistributionAssignmentResource
    {
        return new DistributionAssignmentResource(DistributionAssignments::cancel($distributionAssignment, $request->validated('reason')));
    }

    /**
     * Tambah unit pengganti
     */
    public function addUnit(AddDistributionUnitRequest $request, DistributionAssignment $distributionAssignment): DistributionAssignmentResource
    {
        return new DistributionAssignmentResource(DistributionAssignments::addUnit($distributionAssignment, (int) $request->validated('device_id')));
    }

    /**
     * Keluarkan unit yang belum dipindai
     */
    public function removeUnit(DistributionAssignment $distributionAssignment, DistributionAssignmentUnit $unit): DistributionAssignmentResource
    {
        abort_unless($unit->distribution_assignment_id === $distributionAssignment->id, 404);

        return new DistributionAssignmentResource(DistributionAssignments::removeUnit($distributionAssignment, $unit));
    }

    /**
     * Nyatakan unit hilang
     *
     * Hanya untuk unit yang dilaporkan Kurir tidak ditemukan; status perangkat menjadi Hilang.
     */
    public function confirmLost(DistributionReasonRequest $request, DistributionAssignment $distributionAssignment, DistributionAssignmentUnit $unit): DistributionAssignmentResource
    {
        abort_unless($unit->distribution_assignment_id === $distributionAssignment->id, 404);
        DistributionAssignments::confirmLost($distributionAssignment, $unit, $request->validated('reason'));

        return new DistributionAssignmentResource(DistributionAssignments::detail($distributionAssignment));
    }

    /**
     * Tandai perubahan jadwal sudah ditinjau
     */
    public function acknowledgeScheduleChange(DistributionAssignment $distributionAssignment): DistributionAssignmentResource
    {
        return new DistributionAssignmentResource(DistributionAssignments::acknowledgeScheduleChange($distributionAssignment));
    }
}
