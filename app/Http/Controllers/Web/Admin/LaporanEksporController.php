<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Reporting\ReportCatalog;
use App\Domain\Reporting\ReportExports;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReportFilterRequest;
use App\Models\LearningGroup;
use App\Models\ReportExport;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Pencarian dan ekspor laporan rinci (AD-35). Memanggil Domain yang sama dengan API.
 */
class LaporanEksporController extends Controller
{
    public function index(ReportFilterRequest $request): View
    {
        $type = array_key_exists((string) $request->query('jenis'), ReportCatalog::TYPES) ? (string) $request->query('jenis') : 'participants';
        $filters = $request->filters();

        return view('admin.laporan-ekspor', [
            'types' => ReportCatalog::TYPES, 'type' => $type, 'filters' => $filters + array_fill_keys(ReportExports::FILTERS, null),
            'report' => ReportExports::preview($type, $filters), 'limit' => ReportExports::limit(),
            'schools' => School::query()->orderBy('name')->get(['id', 'name']), 'classes' => SchoolClass::query()->with('school:id,name')->orderBy('name')->get(['id', 'name', 'academic_year', 'school_id']),
            'groups' => LearningGroup::query()->with('division.school:id,name')->orderBy('name')->get(['id', 'name', 'group_division_id'])->map(fn ($g) => (object) ['id' => $g->id, 'label' => trim(($g->division?->school?->name ? $g->division->school->name.' — ' : '').$g->label())])->sortBy('label')->values(),
            'statusOptions' => ReportCatalog::statusOptions($type), 'tutors' => Tutor::query()->orderBy('name')->get(['id', 'name']),
            'exports' => ReportExport::query()->where('user_id', $request->user()->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function export(ReportFilterRequest $request): mixed
    {
        $type = (string) $request->query('jenis');
        abort_unless(array_key_exists($type, ReportCatalog::TYPES), 404);

        try {
            return ReportController::respond(ReportExports::export($type, $request->filters(), $request->user()), $request->validated('format') ?? 'csv');
        } catch (ApiException $e) {
            return back()->withErrors(['export' => $e->getMessage()]);
        }
    }

    public function prepare(ReportFilterRequest $request): RedirectResponse
    {
        $type = (string) $request->input('jenis');
        abort_unless(array_key_exists($type, ReportCatalog::TYPES), 404);
        $e = ReportExports::prepare($type, $request->validated('format') ?? 'csv', $request->filters(), $request->user());

        return redirect()->route('admin.laporan-ekspor', ['jenis' => $type])->with('status', 'Berkas '.ReportExports::title($type).' sedang disiapkan. Anda akan diberi tahu saat siap diunduh.');
    }

    public function download(Request $request, ReportExport $reportExport): Response|RedirectResponse
    {
        try {
            return (new ReportController)->download($request, $reportExport);
        } catch (ApiException $e) {
            return back()->withErrors(['export' => $e->getMessage()]);
        }
    }
}
