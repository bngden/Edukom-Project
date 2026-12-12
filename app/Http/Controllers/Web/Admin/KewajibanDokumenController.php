<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Administration\AdministrationCompleteness;
use App\Domain\Administration\DocumentObligations;
use App\Domain\Administration\DocumentTypes;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CorrectCompletenessRequest;
use App\Http\Requests\Api\V1\ListDocumentObligationsRequest;
use App\Http\Requests\Api\V1\ReasonRequest;
use App\Http\Requests\Api\V1\UpdateDocumentTypeRequest;
use App\Models\DocumentObligation;
use App\Models\DocumentType;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Kewajiban dokumen dan status kelengkapan administrasi (AD-11).
 */
class KewajibanDokumenController extends Controller
{
    public function index(ListDocumentObligationsRequest $request): View
    {
        $filters = $request->validated();
        $year = $filters['academic_year'] ?? $this->currentYear();
        $semester = Semester::tryFrom((string) request('semester')) ?? (now()->month >= 7 ? Semester::Odd : Semester::Even);

        return view('admin.kewajiban-dokumen', [
            'types' => DocumentTypes::all(),
            'obligations' => DocumentObligations::query($filters)->paginate(20)->withQueryString(),
            'filters' => $filters + ['tutor_id' => null, 'school_id' => null, 'document_type_id' => null, 'status' => null, 'academic_year' => null],
            'year' => $year, 'semester' => $semester,
            'completeness' => AdministrationCompleteness::listing($year, $semester),
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateType(UpdateDocumentTypeRequest $request, DocumentType $documentType): RedirectResponse
    {
        $data = $request->validated();
        foreach (['criteria', 'accepted_extensions'] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $data[$key]))));
            }
        }
        DocumentTypes::update($documentType, $data);

        return back()->with('status', "Pengaturan {$documentType->name} disimpan.");
    }

    public function cancel(ReasonRequest $request, DocumentObligation $documentObligation): RedirectResponse
    {
        DocumentObligations::cancel($documentObligation, $request->validated('reason'));

        return back()->with('status', 'Kewajiban dibatalkan.');
    }

    public function sync(): RedirectResponse
    {
        return back()->with('status', DocumentObligations::sync().' kewajiban baru dibentuk.');
    }

    public function correct(CorrectCompletenessRequest $request): RedirectResponse
    {
        $d = $request->validated();
        AdministrationCompleteness::correct(Tutor::query()->findOrFail($d['tutor_id']), School::query()->findOrFail($d['school_id']), $d['academic_year'], Semester::from($d['semester']), $d['status'], $d['reason']);

        return back()->with('status', 'Status kelengkapan dikoreksi.');
    }

    private function currentYear(): string
    {
        $y = (int) now()->format('Y');

        return now()->month >= 7 ? "{$y}/".($y + 1) : ($y - 1)."/{$y}";
    }
}
