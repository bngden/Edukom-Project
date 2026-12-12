<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Administration\DocumentReviews;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DecideDocumentRequest;
use App\Http\Requests\Api\V1\ListDocumentReviewsRequest;
use App\Models\DocumentSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Verifikasi Dokumen (Admin)
 *
 * Pemeriksaan dokumen administrasi tentor (AD-12). Hanya Admin; peran lain 403.
 */
class DocumentReviewController extends Controller
{
    /**
     * Antrean verifikasi
     *
     * Versi terbaru tiap kewajiban; default menampilkan yang Menunggu Verifikasi, terlama dahulu.
     */
    public function index(ListDocumentReviewsRequest $request): JsonResponse
    {
        $page = DocumentReviews::queue($request->validated())->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn (DocumentSubmission $s) => self::resource($s))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * Tetapkan keputusan
     *
     * `results` memuat hasil setiap kriteria. Semua terpenuhi = Terverifikasi; selain itu Perlu Perbaikan dengan `note`.
     */
    public function decide(DecideDocumentRequest $request, DocumentSubmission $documentSubmission): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => self::resource(DocumentReviews::decide($documentSubmission, $d['results'], $d['note'] ?? null))]);
    }

    /**
     * Unduh berkas
     */
    public function download(DocumentSubmission $documentSubmission): StreamedResponse
    {
        abort_unless(Storage::exists($documentSubmission->file_path), 404);

        return Storage::download($documentSubmission->file_path, $documentSubmission->original_name);
    }

    /**
     * @return array<string, mixed>
     */
    public static function resource(DocumentSubmission $s): array
    {
        $o = $s->obligation;

        return [
            'id' => $s->id, 'version' => $s->version, 'file_name' => $s->original_name, 'status' => $s->status->value, 'status_label' => $s->status->label(),
            'submitted_at' => $s->submitted_at->toIso8601String(), 'note' => $s->review_note,
            'obligation' => ['id' => $o->id, 'type' => $o->type->name, 'type_code' => $o->type->code, 'criteria' => $o->type->criteria, 'tutor' => $o->tutor?->name, 'school' => $o->school?->name,
                'program' => $o->program?->name, 'academic_year' => $o->academic_year, 'semester' => $o->semester?->value],
            'review' => $s->review ? ['decision' => $s->review->decision, 'results' => $s->review->results, 'reviewer' => $s->review->reviewer?->name, 'reviewed_at' => $s->review->reviewed_at->toIso8601String(),
                'submission_version' => $s->review->submission_version, 'criteria_version' => $s->review->criteria_version] : null,
        ];
    }
}
