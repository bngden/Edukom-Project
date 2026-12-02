<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Program\ProgramAssignments;
use App\Domain\Program\Programs;
use App\Domain\Reference\ReferenceUsage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\ChangeCoverageFormRequest;
use App\Http\Requests\Web\Admin\StoreAssignmentFormRequest;
use App\Http\Requests\Web\Admin\StoreProgramFormRequest;
use App\Http\Requests\Web\Admin\UpdateProgramFormRequest;
use App\Models\Program;
use App\Models\ProgramAssignment;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Program (AD-03): katalog program dan penetapannya per sekolah dan semester.
 */
class ProgramController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['active', 'inactive', 'all'], true)
            ? $request->query('status')
            : 'all';

        $programs = Program::query()
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'))
            ->orderBy('code')
            ->get();

        $usage = ReferenceUsage::countsFor(Program::class, $programs->modelKeys());
        $programs->each(fn (Program $p) => $p->usage_count = $usage[$p->id]);

        // Penetapan ditampilkan per sekolah yang dipilih, agar daftarnya tetap terbatas.
        $schools = School::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $school = $request->integer('sekolah') > 0
            ? $schools->firstWhere('id', $request->integer('sekolah'))
            : $schools->first();

        $assignments = $school === null ? collect() : ProgramAssignment::query()
            ->where('school_id', $school->id)
            ->with(['program', 'coverage.schoolClass'])
            ->orderByDesc('academic_year')
            ->orderBy('semester')
            ->get();

        return view('admin.program', [
            'programs' => $programs,
            'status' => $status,
            'schools' => $schools,
            'school' => $school,
            'assignments' => $assignments,
            'activePrograms' => $programs->where('is_active', true)->values(),
            'classes' => $school === null ? collect() : $school->classes()->get(),
            'participantCounts' => $assignments->mapWithKeys(
                fn (ProgramAssignment $a) => [$a->id => ProgramAssignments::participantCountOn($a)],
            ),
        ]);
    }

    public function store(StoreProgramFormRequest $request): RedirectResponse
    {
        $program = Programs::create($request->validated());

        return back()->with('status', "Program \"{$program->code}\" ditambahkan.");
    }

    public function update(UpdateProgramFormRequest $request, Program $program): RedirectResponse
    {
        Programs::update($program, $request->validated());

        return back()->with('status', "Program \"{$program->code}\" disimpan.");
    }

    public function destroy(Program $program): RedirectResponse
    {
        Programs::delete($program);

        return back()->with('status', 'Program dihapus.');
    }

    public function changeCoverage(ChangeCoverageFormRequest $request, School $school, ProgramAssignment $assignment): RedirectResponse
    {
        ProgramAssignments::changeCoverage(
            $school,
            $assignment,
            $request->validated('class_ids'),
            (string) $request->validated('effective_from'),
            $request->validated('reason'),
        );

        return back()->with('status', 'Cakupan kelas diperbarui.');
    }

    public function deactivate(Request $request, Program $program): RedirectResponse
    {
        Programs::deactivate($program, $request->string('reason')->value() ?: null);

        return back()->with('status', 'Program dinonaktifkan.');
    }

    public function activate(Program $program): RedirectResponse
    {
        Programs::activate($program);

        return back()->with('status', 'Program diaktifkan kembali.');
    }

    public function storeAssignment(StoreAssignmentFormRequest $request, School $school): RedirectResponse
    {
        $program = Program::query()->findOrFail($request->validated('program_id'));
        ProgramAssignments::create($school, $program, $request->validated());

        return to_route('admin.program', ['sekolah' => $school->id])
            ->with('status', "Program {$program->code} ditetapkan.");
    }
}
