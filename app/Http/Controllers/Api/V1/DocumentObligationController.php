<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Administration\AdministrationCompleteness;
use App\Domain\Administration\DocumentObligations;
use App\Domain\Administration\DocumentTypes;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CorrectCompletenessRequest;
use App\Http\Requests\Api\V1\ListCompletenessRequest;
use App\Http\Requests\Api\V1\ListDocumentObligationsRequest;
use App\Http\Requests\Api\V1\ReasonRequest;
use App\Http\Requests\Api\V1\UpdateDocumentTypeRequest;
use App\Models\DocumentObligation;
use App\Models\DocumentType;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;

/**
 * @group Kewajiban Dokumen (Admin)
 *
 * Jenis dokumen, kewajiban tentor, dan status kelengkapan administrasi (AD-11). Hanya Admin; peran lain 403.
 */
class DocumentObligationController extends Controller
{
    /**
     * Daftar jenis dokumen
     */
    public function types(): JsonResponse
    {
        return response()->json(['data' => DocumentTypes::all()->map(fn (DocumentType $t) => self::type($t))]);
    }

    /**
     * Ubah jenis dokumen
     *
     * Berlaku untuk kewajiban baru; `apply_to_existing=true` menerapkan tenggat baru pada kewajiban aktif yang ada.
     */
    public function updateType(UpdateDocumentTypeRequest $request, DocumentType $documentType): JsonResponse
    {
        return response()->json(['data' => self::type(DocumentTypes::update($documentType, $request->validated()))]);
    }

    /**
     * Daftar kewajiban
     */
    public function index(ListDocumentObligationsRequest $request): JsonResponse
    {
        $page = DocumentObligations::query($request->validated())->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn (DocumentObligation $o) => self::obligation($o))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * Batalkan kewajiban (alasan wajib; tidak dihapus)
     */
    public function cancel(ReasonRequest $request, DocumentObligation $documentObligation): JsonResponse
    {
        return response()->json(['data' => self::obligation(DocumentObligations::cancel($documentObligation, $request->validated('reason')))]);
    }

    /**
     * Hapus kewajiban (selalu ditolak 409)
     */
    public function destroy(DocumentObligation $documentObligation): never
    {
        DocumentObligations::delete($documentObligation);
    }

    /**
     * Bentuk kewajiban dari Penugasan Sah
     */
    public function sync(): JsonResponse
    {
        return response()->json(['data' => ['created' => DocumentObligations::sync()]]);
    }

    /**
     * Status kelengkapan administrasi per tentor dan sekolah
     */
    public function completeness(ListCompletenessRequest $request): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => AdministrationCompleteness::listing($d['academic_year'], Semester::from($d['semester']), $d['school_id'] ?? null, $d['status'] ?? null)]);
    }

    /**
     * Koreksi status kelengkapan (alasan wajib)
     */
    public function correct(CorrectCompletenessRequest $request): JsonResponse
    {
        $d = $request->validated();
        $semester = Semester::from($d['semester']);
        $tutor = Tutor::query()->findOrFail($d['tutor_id']);
        $school = School::query()->findOrFail($d['school_id']);
        AdministrationCompleteness::correct($tutor, $school, $d['academic_year'], $semester, $d['status'], $d['reason']);

        return response()->json(['data' => AdministrationCompleteness::status($tutor, $school, $d['academic_year'], $semester)]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function type(DocumentType $t): array
    {
        return ['id' => $t->id, 'code' => $t->code, 'name' => $t->name, 'period' => $t->period->value, 'period_label' => $t->period->label(), 'scope' => $t->scope->value,
            'scope_label' => $t->scope->label(), 'due_days' => $t->due_days, 'criteria' => $t->criteria, 'accepted_extensions' => $t->accepted_extensions,
            'is_bonus_requirement' => $t->is_bonus_requirement, 'is_active' => $t->is_active];
    }

    /**
     * @return array<string, mixed>
     */
    public static function obligation(DocumentObligation $o): array
    {
        return ['id' => $o->id, 'type' => ['id' => $o->document_type_id, 'name' => $o->type?->name], 'tutor' => ['id' => $o->tutor_id, 'name' => $o->tutor?->name],
            'school' => ['id' => $o->school_id, 'name' => $o->school?->name], 'program' => $o->program_id ? ['id' => $o->program_id, 'name' => $o->program?->name] : null,
            'academic_year' => $o->academic_year, 'semester' => $o->semester?->value, 'due_date' => $o->due_date->toDateString(), 'status' => $o->status->value,
            'status_label' => $o->status->label(), 'cancel_reason' => $o->cancel_reason, 'submissions_count' => $o->submissions_count ?? $o->submissions()->count()];
    }
}
