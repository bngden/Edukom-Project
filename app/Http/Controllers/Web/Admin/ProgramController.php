<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Program\Programs;
use App\Domain\Reference\ReferenceUsage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\StoreProgramFormRequest;
use App\Http\Requests\Web\Admin\UpdateProgramFormRequest;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Program (AD-03): katalog program. Program dipilih pada baris kesepakatan jadwal (AD-06).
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

        return view('admin.program', [
            'programs' => $programs,
            'status' => $status,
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
