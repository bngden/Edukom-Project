<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Distribution\DistributionAssignments;
use App\Enums\DistributionKind;
use App\Enums\DistributionStatus;
use App\Enums\MeetingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AddDistributionUnitRequest;
use App\Http\Requests\Api\V1\ChangeCourierRequest;
use App\Http\Requests\Api\V1\DistributionReasonRequest;
use App\Http\Requests\Api\V1\ListDistributionAssignmentsRequest;
use App\Http\Requests\Api\V1\StoreDistributionAssignmentRequest;
use App\Http\Requests\Api\V1\UpdateDistributionAssignmentRequest;
use App\Models\DeviceIssueReport;
use App\Models\DistributionAssignment;
use App\Models\DistributionAssignmentUnit;
use App\Models\Meeting;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Distribusi perangkat: penugasan Kurir dan pemantauan (AD-31, AD-32).
 */
class DistribusiController extends Controller
{
    public function index(ListDistributionAssignmentsRequest $request): View
    {
        $filters = $request->validated();

        return view('admin.distribusi', [
            'assignments' => DistributionAssignments::query($filters)->paginate(20)->withQueryString(),
            'filters' => $filters + ['status' => null, 'kind' => null, 'school_id' => null, 'courier_id' => null, 'from' => null, 'to' => null],
            'statuses' => DistributionStatus::cases(),
            'kinds' => DistributionKind::cases(),
            'couriers' => DistributionAssignments::couriers(),
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        $schoolId = (int) request('school_id');
        $kind = DistributionKind::tryFrom((string) request('kind')) ?? DistributionKind::Delivery;
        $meetings = $schoolId ? Meeting::query()->with('group:id,name')->where('school_id', $schoolId)->where('status', MeetingStatus::Published)->whereDate('date', '>=', today())->orderBy('date')->orderBy('starts_at')->limit(100)->get() : collect();
        $meetingIds = array_map('intval', (array) request('meeting_ids'));

        $issue = request('source_issue_id') ? DeviceIssueReport::query()->find((int) request('source_issue_id')) : null;
        if ($issue && $kind === DistributionKind::Pickup && $issue->school_id === $schoolId) {
            $pickupDevices = collect([$issue->device]);
        }

        return view('admin.distribusi-buat', [
            'kinds' => DistributionKind::cases(), 'kind' => $kind, 'schoolId' => $schoolId, 'meetings' => $meetings, 'meetingIds' => $meetingIds,
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
            'couriers' => DistributionAssignments::couriers(),
            'issueId' => (int) request('source_issue_id') ?: null,
            'devices' => $pickupDevices ?? ($schoolId && ($meetingIds || ! $kind->isDelivery()) ? DistributionAssignments::eligibleDevices($kind, $schoolId, $meetingIds) : collect()),
        ]);
    }

    public function store(StoreDistributionAssignmentRequest $request): RedirectResponse
    {
        $assignment = DistributionAssignments::create($request->validated());

        return to_route('admin.distribusi.show', $assignment)->with('status', "Penugasan {$assignment->number} dibuat.");
    }

    public function show(DistributionAssignment $distributionAssignment): View
    {
        return view('admin.distribusi-detail', [
            'a' => DistributionAssignments::detail($distributionAssignment),
            'couriers' => DistributionAssignments::couriers(),
        ]);
    }

    public function update(UpdateDistributionAssignmentRequest $request, DistributionAssignment $distributionAssignment): RedirectResponse
    {
        DistributionAssignments::update($distributionAssignment, $request->validated());

        return back()->with('status', 'Penugasan disimpan.');
    }

    public function changeCourier(ChangeCourierRequest $request, DistributionAssignment $distributionAssignment): RedirectResponse
    {
        DistributionAssignments::changeCourier($distributionAssignment, (int) $request->validated('courier_id'), $request->validated('reason'));

        return back()->with('status', 'Kurir diganti.');
    }

    public function cancel(DistributionReasonRequest $request, DistributionAssignment $distributionAssignment): RedirectResponse
    {
        DistributionAssignments::cancel($distributionAssignment, $request->validated('reason'));

        return back()->with('status', 'Penugasan dibatalkan.');
    }

    public function addUnit(AddDistributionUnitRequest $request, DistributionAssignment $distributionAssignment): RedirectResponse
    {
        DistributionAssignments::addUnit($distributionAssignment, (int) $request->validated('device_id'));

        return back()->with('status', 'Unit ditambahkan.');
    }

    public function removeUnit(DistributionAssignment $distributionAssignment, DistributionAssignmentUnit $unit): RedirectResponse
    {
        abort_unless($unit->distribution_assignment_id === $distributionAssignment->id, 404);
        DistributionAssignments::removeUnit($distributionAssignment, $unit);

        return back()->with('status', 'Unit dikeluarkan.');
    }

    public function confirmLost(DistributionReasonRequest $request, DistributionAssignment $distributionAssignment, DistributionAssignmentUnit $unit): RedirectResponse
    {
        abort_unless($unit->distribution_assignment_id === $distributionAssignment->id, 404);
        DistributionAssignments::confirmLost($distributionAssignment, $unit, $request->validated('reason'));

        return back()->with('status', 'Unit dinyatakan hilang.');
    }

    public function acknowledgeScheduleChange(DistributionAssignment $distributionAssignment): RedirectResponse
    {
        DistributionAssignments::acknowledgeScheduleChange($distributionAssignment);

        return back()->with('status', 'Perubahan jadwal ditandai sudah ditinjau.');
    }
}
