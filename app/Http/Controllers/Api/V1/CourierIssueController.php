<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Inventory\DeviceIssues;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Courier\StoreIssueRequest;
use App\Http\Resources\V1\DeviceIssueReportResource;
use App\Models\DeviceIssueReport;
use App\Models\DistributionAssignmentUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Laporan Kendala (Kurir)
 *
 * Kurir membuat laporan kendala perangkat dan melihat laporan miliknya sendiri (KR-04).
 */
class CourierIssueController extends Controller
{
    /**
     * Laporan saya
     *
     * Hanya laporan yang dibuat oleh Kurir yang sedang masuk; status Dilaporkan, Dikonfirmasi, Ditolak, atau Ditutup.
     */
    public function index(): AnonymousResourceCollection
    {
        return DeviceIssueReportResource::collection(DeviceIssueReport::query()
            ->with(['device:id,asset_code,device_type_id,status', 'device.type:id,name', 'school:id,name', 'reporter:id,name', 'category:id,name,is_damage'])
            ->where('reporter_id', auth()->id())->latest('reported_at')->paginate(25));
    }

    /**
     * Buat laporan kendala
     *
     * Multipart: `device_id`, `category_id`, `description`, `photo` (kamera, JPG/PNG maks. 5 MB), `client_token` (UUID dari klien; kirim ulang tidak membuat laporan ganda),
     * `client_created_at` (informasi). Kategori kerusakan langsung menandai perangkat Rusak. Waktu laporan = waktu server.
     */
    public function store(StoreIssueRequest $request): JsonResponse
    {
        $data = $request->validated();
        if (! empty($data['assignment_unit_id'])) {
            $unit = DistributionAssignmentUnit::query()->with('assignment')->find($data['assignment_unit_id']);
            if (! $unit || $unit->assignment->courier_id !== $request->user()->id || $unit->device_id !== (int) $data['device_id']) {
                throw ApiException::validation('Unit penjemputan tidak sesuai.', ['assignment_unit_id' => ['Unit bukan bagian dari tugas Anda.']]);
            }
        }

        $existing = DeviceIssueReport::query()->where('client_token', $data['client_token'])->where('reporter_id', $request->user()->id)->exists();
        $report = DeviceIssues::report($data, $request->file('photo'), $request->user());

        return (new DeviceIssueReportResource($report))->response()->setStatusCode($existing ? 200 : 201);
    }
}
