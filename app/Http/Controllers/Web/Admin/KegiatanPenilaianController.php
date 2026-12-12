<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Administration\AssessmentActivities;
use App\Enums\AssessmentKind;
use App\Enums\MeetingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListAssessmentActivitiesRequest;
use App\Http\Requests\Api\V1\StoreAssessmentActivityRequest;
use App\Models\AssessmentActivity;
use App\Models\Meeting;
use App\Models\Program;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Kegiatan penilaian (AD-13).
 */
class KegiatanPenilaianController extends Controller
{
    public function index(ListAssessmentActivitiesRequest $request): View
    {
        $filters = $request->validated();
        $school = request('sekolah', $filters['school_id'] ?? null);
        $filters['school_id'] = $school;

        return view('admin.kegiatan-penilaian', [
            'activities' => AssessmentActivities::query($filters)->paginate(20)->withQueryString(),
            'filters' => $filters + ['school_id' => null, 'program_id' => null, 'status' => null],
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
            'programs' => Program::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'kinds' => AssessmentKind::cases(),
            'meetings' => Meeting::query()->with('program:id,name', 'school:id,name')->where('status', '!=', MeetingStatus::Cancelled)->whereDate('date', '>=', today()->subMonths(1))
                ->when($school, fn ($q) => $q->where('school_id', $school))->orderBy('date')->limit(300)->get(),
        ]);
    }

    public function store(StoreAssessmentActivityRequest $request): RedirectResponse
    {
        $a = AssessmentActivities::create($request->validated());

        return back()->with('status', "Kegiatan {$a->name} dibuat.");
    }

    public function update(StoreAssessmentActivityRequest $request, AssessmentActivity $assessmentActivity): RedirectResponse
    {
        AssessmentActivities::update($assessmentActivity, $request->validated());

        return back()->with('status', 'Kegiatan diperbarui.');
    }

    public function toggle(AssessmentActivity $assessmentActivity): RedirectResponse
    {
        $a = AssessmentActivities::setActive($assessmentActivity, ! $assessmentActivity->is_active);

        return back()->with('status', "Kegiatan {$a->name} ".($a->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}
