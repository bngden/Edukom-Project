<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Grouping\GroupDivisions;
use App\Domain\Grouping\GroupMemberships;
use App\Domain\Grouping\SessionPlanSources;
use App\Domain\Grouping\SessionPlans;
use App\Enums\DeviceSource;
use App\Enums\EnrollmentStatus;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\ChangeMembershipFormRequest;
use App\Http\Requests\Web\Admin\FinalizeDivisionFormRequest;
use App\Http\Requests\Web\Admin\RenameGroupFormRequest;
use App\Http\Requests\Web\Admin\SaveDraftFormRequest;
use App\Http\Requests\Web\Admin\SessionPlanFormRequest;
use App\Http\Requests\Web\Admin\StoreDivisionFormRequest;
use App\Http\Requests\Web\Admin\UpdateDivisionFormRequest;
use App\Models\GroupDivision;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman Kelompok (AD-04): pembagian kelompok per cakupan dan rencana sesi per semester.
 * Aturan bisnis di App\Domain\Grouping.
 */
class KelompokController extends Controller
{
    public function index(Request $request): View
    {
        $schools = School::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $school = $schools->firstWhere('id', $request->integer('sekolah')) ?? $schools->first();
        $year = $this->academicYear($request);
        $semester = Semester::tryFrom((string) $request->query('semester')) ?? (today()->month >= 7 ? Semester::Odd : Semester::Even);

        $data = [
            'schools' => $schools,
            'school' => $school,
            'year' => $year,
            'semester' => $semester,
            'semesters' => Semester::cases(),
            'query' => ['sekolah' => $school?->id, 'tahun' => $year, 'semester' => $semester->value],
            'divisions' => collect(),
            'division' => null,
            'freeClasses' => collect(),
            'plan' => null,
            'autoTutors' => null,
            'autoLaptops' => null,
            'schoolComputers' => $school?->deviceSourceFor($year) === DeviceSource::SchoolComputer,
        ];

        if ($school === null) {
            return view('admin.kelompok', $data);
        }

        $data['divisions'] = GroupDivision::query()
            ->where('school_id', $school->id)->where('academic_year', $year)
            ->with(['classes:id,name,grade', 'groups:id,group_division_id,name'])
            ->orderBy('grade')->orderBy('id')->limit(50)->get();

        // Kelas yang belum dibagi, untuk membuat pembagian baru (satu kelas hanya pada satu pembagian).
        $data['freeClasses'] = SchoolClass::query()
            ->where('school_id', $school->id)->where('academic_year', $year)
            ->whereNotIn('id', fn ($q) => $q->from('group_division_classes')->select('school_class_id'))
            ->withCount(['enrollments' => fn ($q) => $q->where('status', EnrollmentStatus::Validated)])
            ->orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade']);

        $data['plan'] = SessionPlans::latest($school, $year, $semester);
        $data['autoTutors'] = SessionPlanSources::tutorsPerDay($school, $year, $semester);
        $data['autoLaptops'] = SessionPlanSources::laptopsAvailable();

        $division = $data['divisions']->firstWhere('id', $request->integer('pembagian')) ?? $data['divisions']->first();

        if ($division !== null) {
            $data['division'] = $division;
            $date = $division->isFinal() ? today() : null;
            $data['check'] = GroupDivisions::check($division, $date);
            $data['students'] = $this->studentsFor($division, $date);
        }

        return view('admin.kelompok', $data);
    }

    public function store(StoreDivisionFormRequest $request, School $school): RedirectResponse
    {
        $division = GroupDivisions::create($school, $request->validated());

        return $this->back($school, $division)->with('status', 'Pembagian dibuat dengan usulan '.$division->groups()->count().' kelompok.');
    }

    public function update(UpdateDivisionFormRequest $request, School $school, GroupDivision $division): RedirectResponse
    {
        abort_unless($division->school_id === $school->id, 404);

        $data = $request->validated();
        GroupDivisions::updateBasics($division, collect($data)->except('repropose')->all(), (bool) $data['repropose']);

        return $this->back($school, $division)->with('status', $data['repropose'] ? 'Data dasar disimpan dan usulan dihitung ulang.' : 'Data dasar disimpan.');
    }

    public function saveDraft(SaveDraftFormRequest $request, School $school, GroupDivision $division): RedirectResponse
    {
        abort_unless($division->school_id === $school->id, 404);

        $placements = collect($request->validated('placements'))
            ->mapWithKeys(fn (array $p) => [(int) $p['student_id'] => $p['learning_group_id']])
            ->all();

        GroupDivisions::saveDraft($division, $placements);

        return $this->back($school, $division)->with('status', 'Draf disimpan.');
    }

    public function finalize(FinalizeDivisionFormRequest $request, School $school, GroupDivision $division): RedirectResponse
    {
        abort_unless($division->school_id === $school->id, 404);

        GroupDivisions::finalize($division, $request->validated('effective_from'));

        return $this->back($school, $division)->with('status', 'Pembagian ditetapkan Final.');
    }

    public function renameGroup(RenameGroupFormRequest $request, School $school, GroupDivision $division, LearningGroup $group): RedirectResponse
    {
        abort_unless($division->school_id === $school->id && $group->group_division_id === $division->id, 404);

        GroupDivisions::renameGroup($group, $request->validated('name'));

        return $this->back($school, $division)->with('status', 'Nama kelompok diubah.');
    }

    public function changeMembership(ChangeMembershipFormRequest $request, School $school, GroupDivision $division): RedirectResponse
    {
        abort_unless($division->school_id === $school->id, 404);

        $data = $request->validated();
        $student = Student::query()->findOrFail($data['student_id']);
        $group = $data['learning_group_id'] === null ? null : LearningGroup::query()->findOrFail($data['learning_group_id']);

        GroupMemberships::change($division, $student, $group, $data['effective_from'], $data['reason']);

        return $this->back($school, $division)->with('status', "Keanggotaan {$student->name} diubah mulai {$data['effective_from']}.");
    }

    public function calculatePlan(SessionPlanFormRequest $request, School $school): RedirectResponse
    {
        $data = $request->validated();
        $semester = Semester::from($data['semester']);

        // Tentor tersedia dan laptop diisi otomatis dari ketersediaan tentor dan inventaris, bukan ketikan Admin.
        $data['tutors_per_day'] = SessionPlanSources::tutorsPerDay($school, $data['academic_year'], $semester);
        $data['laptops_available'] = SessionPlanSources::laptopsAvailable();

        $plan = SessionPlans::calculate($school, $data);

        return to_route('admin.kelompok', ['sekolah' => $school->id, 'tahun' => $plan->academic_year, 'semester' => $plan->semester->value])
            ->withFragment('rencana-sesi')
            ->with('status', 'Rencana sesi dihitung dan disimpan.');
    }

    /**
     * Siswa dalam cakupan beserta kelompoknya pada tanggal tertentu (null = Draf).
     *
     * @return Collection<int, array{id: int, name: string, class: string, group_ids: list<int>}>
     */
    private function studentsFor(GroupDivision $division, ?CarbonInterface $date): Collection
    {
        $groupsByStudent = GroupMembership::query()
            ->whereIn('learning_group_id', $division->groups->modelKeys())
            ->where(fn ($q) => GroupMembership::applyActiveOn($q, $date))
            ->get(['student_id', 'learning_group_id'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('learning_group_id')->map(fn ($id) => (int) $id)->all());

        return StudentEnrollment::query()
            ->whereIn('school_class_id', $division->classes->modelKeys())
            ->where('status', EnrollmentStatus::Validated)
            ->activeOn($date ?? today())
            ->with(['student:id,name', 'schoolClass:id,name'])
            ->limit(500)
            ->get(['id', 'student_id', 'school_class_id'])
            ->sortBy(fn ($e) => $e->student?->name)
            ->map(fn ($e) => [
                'id' => $e->student_id,
                'name' => $e->student?->name,
                'class' => $e->schoolClass?->name,
                'group_ids' => $groupsByStudent[$e->student_id] ?? [],
            ])
            ->values();
    }

    private function academicYear(Request $request): string
    {
        $year = (string) $request->query('tahun');

        if (preg_match('/^\d{4}\/\d{4}$/', $year) === 1) {
            return $year;
        }

        $start = today()->month >= 7 ? today()->year : today()->year - 1;

        return $start.'/'.($start + 1);
    }

    private function back(School $school, GroupDivision $division): RedirectResponse
    {
        return to_route('admin.kelompok', ['sekolah' => $school->id, 'tahun' => $division->academic_year, 'pembagian' => $division->id]);
    }
}
