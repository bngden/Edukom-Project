<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Administration\AssessmentActivities;
use App\Domain\Students\GradeMonitor;
use App\Domain\Students\StudentGrades;
use App\Models\LearningGroup;
use App\Models\Tutor;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Enums\AssessmentKind;
use App\Enums\MeetingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListAssessmentActivitiesRequest;
use App\Http\Requests\Api\V1\StoreAssessmentActivityRequest;
use App\Models\AssessmentActivity;
use App\Models\AssessmentEntry;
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
        if (request('tab') !== 'tambahan') {
            return $this->monitoring();
        }

        $filters = $request->validated();
        $school = request('sekolah', $filters['school_id'] ?? null);
        $filters['school_id'] = $school;

        $activities = AssessmentActivities::query($filters)->paginate(20)->withQueryString();
        // Catatan nilai/portofolio per kegiatan untuk disclosure "N catatan" (maks. 100 terbaru per kegiatan).
        $entries = AssessmentEntry::query()->whereIn('assessment_activity_id', $activities->pluck('id'))
            ->join('students', 'students.id', '=', 'assessment_entries.student_id')
            ->join('meetings', 'meetings.id', '=', 'assessment_entries.meeting_id')
            ->leftJoin('tutors', 'tutors.id', '=', 'assessment_entries.tutor_id')
            ->orderByDesc('meetings.date')->orderBy('students.name')
            ->get(['assessment_entries.assessment_activity_id', 'assessment_entries.score', 'assessment_entries.portfolio_name', 'assessment_entries.note',
                'students.name as student_name', 'tutors.name as tutor_name', 'meetings.date as meeting_date'])
            ->groupBy('assessment_activity_id')->map(fn ($g) => $g->take(100));

        return view('admin.kegiatan-penilaian', [
            'entries' => $entries,
            'activities' => $activities,
            'filters' => $filters + ['school_id' => null, 'program_id' => null, 'status' => null],
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
            'programs' => Program::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'kinds' => AssessmentKind::cases(),
            'meetings' => Meeting::query()->with('program:id,name', 'school:id,name', 'group:id,name')->where('status', '!=', MeetingStatus::Cancelled)->whereDate('date', '>=', today()->subMonths(1))
                ->orderBy('date')->orderBy('starts_at')->orderBy('learning_group_id')->limit(1500)->get(),
        ]);
    }

    private function monitoring(): View
    {
        $school = request()->integer('sekolah') ?: null;
        $weeks = GradeMonitor::weeks($school);
        $picked = request('minggu') ? StudentGrades::weekStart((string) request('minggu')) : GradeMonitor::defaultWeek($weeks);
        $rows = $picked ? GradeMonitor::rows($picked, $school) : collect();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paged = new LengthAwarePaginator($rows->forPage($page, 15)->values(), $rows->count(), 15, $page, ['path' => request()->url(), 'query' => request()->query()]);

        return view('admin.kegiatan-penilaian-pantau', [
            'schools' => School::query()->orderBy('name')->get(['id', 'name']), 'school' => $school, 'weeks' => $weeks, 'week' => $picked, 'rows' => $paged,
            'tambahanCount' => AssessmentActivity::query()->count(),
        ]);
    }

    public function monitor(int $group): View
    {
        $programId = request()->integer('modul');
        $tutorId = request()->integer('tentor');
        abort_unless($programId > 0 && $tutorId > 0, 404);
        $g = LearningGroup::query()->findOrFail($group);
        $weeks = GradeMonitor::weeks();
        $week = request('minggu') ? StudentGrades::weekStart((string) request('minggu')) : (GradeMonitor::defaultWeek($weeks) ?? StudentGrades::weekStart(now()));
        $meeting = Meeting::query()->with('school:id,name', 'program:id,name')->where('learning_group_id', $g->id)->where('program_id', $programId)->firstOrFail();

        return view('admin.kegiatan-penilaian-detail', [
            'group' => $g, 'school' => $meeting->school, 'program' => $meeting->program, 'tutor' => Tutor::query()->findOrFail($tutorId),
            'weeks' => $weeks, 'week' => $week, 'detail' => GradeMonitor::detail($g->id, $programId, $tutorId, $week),
        ]);
    }

    /** Unduh Excel detail penilaian satu kelompok, modul, tentor, dan pekan (data sama dengan halaman detail). */
    public function unduh(int $group): \Symfony\Component\HttpFoundation\Response
    {
        $programId = request()->integer('modul');
        $tutorId = request()->integer('tentor');
        abort_unless($programId > 0 && $tutorId > 0, 404);
        $g = LearningGroup::query()->findOrFail($group);
        $week = request('minggu') ? StudentGrades::weekStart((string) request('minggu')) : StudentGrades::weekStart(now());
        $meeting = Meeting::query()->with('school:id,name', 'program:id,name')->where('learning_group_id', $g->id)->where('program_id', $programId)->firstOrFail();
        $tutor = Tutor::query()->findOrFail($tutorId);
        $detail = GradeMonitor::detail($g->id, $programId, $tutorId, $week);

        $x = (new \App\Domain\Reporting\XlsxWriter)
            ->row(['Penilaian Siswa'], true)
            ->row(['Sekolah', $meeting->school->name])->row(['Kelompok', $g->label()])->row(['Modul', $meeting->program->name])->row(['Tentor', $tutor->name])
            ->row(['Pekan', StudentGrades::weekLabel($week)])->blank()
            ->row(['No', 'Nama', 'Teori', 'Praktik', 'Catatan', 'Portofolio'], true);
        foreach ($detail['students'] as $i => $s) {
            $x->row([$i + 1, $s['name'], $s['theory'], $s['practical'], (string) ($s['note'] ?? ''), collect($s['portfolios'])->pluck('title')->join(', ')]);
        }

        \App\Domain\Audit\Audit::record('report.exported', ['type' => 'report', 'label' => 'Penilaian '.$g->label()], null, ['Baris' => count($detail['students']), 'Penyaring' => 'Pekan '.$week->toDateString().'; Tentor '.$tutor->name]);

        $name = 'penilaian-'.\Illuminate\Support\Str::slug($meeting->school->name.' '.$g->label()).'-'.$week->toDateString().'.xlsx';

        return response($x->render('Penilaian'), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    public function berkas(int $portfolio): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $p = \App\Models\StudentPortfolio::query()->findOrFail($portfolio);
        abort_unless(\Illuminate\Support\Facades\Storage::exists($p->file_path), 404);

        return \Illuminate\Support\Facades\Storage::response($p->file_path, $p->file_name);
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
