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
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Rekap kelengkapan administrasi tentor per sekolah dan semester, dengan filter sekolah, tentor, dan status.
     */
    public function completeness(Request $request): View
    {
        $filters = $request->validate([
            'academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['nullable', Rule::in(['odd', 'even'])],
            'school_id' => ['nullable', 'integer'],
            'tutor_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['complete', 'incomplete'])],
        ]);

        $year = $filters['academic_year'] ?? $this->currentYear();
        $semester = Semester::tryFrom((string) ($filters['semester'] ?? '')) ?? (now()->month >= 7 ? Semester::Odd : Semester::Even);
        $schoolId = filled($filters['school_id'] ?? null) ? (int) $filters['school_id'] : null;
        $tutorId = filled($filters['tutor_id'] ?? null) ? (int) $filters['tutor_id'] : null;
        $status = $filters['status'] ?? null;

        return view('admin.kelengkapan-administrasi', [
            'year' => $year, 'semester' => $semester,
            'schoolId' => $schoolId, 'tutorId' => $tutorId, 'status' => $status,
            'completeness' => AdministrationCompleteness::listing($year, $semester, $schoolId, $status, $tutorId),
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
            'tutors' => Tutor::query()->whereIn('id', DocumentObligation::query()->select('tutor_id'))->orderBy('name')->get(['id', 'name']),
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
