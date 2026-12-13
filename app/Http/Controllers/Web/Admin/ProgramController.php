<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Administration\CurriculumAttachments;
use App\Domain\Program\Programs;
use App\Domain\Program\ProgramTargets;
use App\Domain\Reference\ReferenceUsage;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\StoreProgramFormRequest;
use App\Http\Requests\Web\Admin\UpdateProgramFormRequest;
use App\Models\CurriculumAttachment;
use App\Models\Program;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman Program (AD-03): katalog program dan pemantauan target. Program dipilih pada baris kesepakatan jadwal (AD-06).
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
            ->limit(500)
            ->get();

        $usage = ReferenceUsage::countsFor(Program::class, $programs->modelKeys());
        $programs->each(fn (Program $p) => $p->usage_count = $usage[$p->id]);

        $schools = School::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $school = $schools->firstWhere('id', $request->integer('sekolah')) ?? $schools->first();
        $year = $this->academicYear($request);
        $semester = Semester::tryFrom((string) $request->query('semester')) ?? (today()->month >= 7 ? Semester::Odd : Semester::Even);

        return view('admin.program', [
            'programs' => $programs,
            'status' => $status,
            'schools' => $schools,
            'school' => $school,
            'year' => $year,
            'semester' => $semester,
            'semesters' => Semester::cases(),
            'curricula' => $school === null ? collect() : CurriculumAttachments::latestFor($school->id, $year),
            'targets' => $school === null ? null : ProgramTargets::forSchool($school, $year, $semester),
        ]);
    }

    public function curriculumFile(CurriculumAttachment $attachment): StreamedResponse
    {
        abort_unless(Storage::exists($attachment->file_path), 404);

        return Storage::download($attachment->file_path, $attachment->original_name);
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
}
