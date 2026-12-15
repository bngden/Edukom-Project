<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Distribution\CourierTasks;
use App\Enums\DistributionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\DistributionAssignmentResource;
use App\Models\DistributionAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * @group Tugas Distribusi (Kurir)
 *
 * Tugas milik Kurir yang sedang masuk (KR-01). Hanya baca; tidak ada endpoint menolak tugas.
 */
class CourierAssignmentController extends Controller
{
    /**
     * Daftar tugas saya
     *
     * @queryParam status string Penyaring: assigned, in_progress, completed, cancelled. Example: assigned
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $status = DistributionStatus::tryFrom((string) $request->query('status'));
        $q = CourierTasks::query($request->user(), $status);
        $q = ($status === null || $status->isActive()) ? $q->orderBy('scheduled_at') : $q->orderByDesc('scheduled_at');

        return DistributionAssignmentResource::collection($q->orderBy('id')->paginate(20)->withQueryString());
    }

    /**
     * Rincian tugas saya
     *
     * Tugas Kurir lain dijawab 403 dan dicatat.
     */
    public function show(DistributionAssignment $distributionAssignment): DistributionAssignmentResource
    {
        Gate::authorize('view', $distributionAssignment);

        return new DistributionAssignmentResource(CourierTasks::detail($distributionAssignment));
    }
}
