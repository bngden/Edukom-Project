<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Administration\DocumentReviews;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListDocumentReviewsRequest;
use App\Models\DocumentSubmission;
use App\Models\DocumentType;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Verifikasi dokumen administrasi tentor (AD-12).
 */
class VerifikasiDokumenController extends Controller
{
    public function index(ListDocumentReviewsRequest $request): View
    {
        $filters = $request->validated();

        return view('admin.verifikasi-dokumen', [
            'items' => DocumentReviews::queue($filters)->paginate(15)->withQueryString(),
            'filters' => $filters + ['school_id' => null, 'document_type_id' => null, 'status' => null],
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
            'types' => DocumentType::query()->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function decide(Request $request, DocumentSubmission $documentSubmission): RedirectResponse
    {
        $data = $request->validate(['met' => ['required', 'array'], 'met.*' => ['in:0,1'], 'note' => ['nullable', 'string', 'max:2000']], [], ['met' => 'hasil kriteria', 'note' => 'catatan']);
        $criteria = $documentSubmission->obligation->type->criteria;
        $results = collect($criteria)->map(fn ($c, $i) => ['criterion' => $c, 'met' => ($data['met'][$i] ?? '0') === '1'])->all();
        $s = DocumentReviews::decide($documentSubmission, $results, $data['note'] ?? null);

        return back()->with('status', 'Keputusan disimpan: '.$s->status->label().'.');
    }

    public function download(DocumentSubmission $documentSubmission): StreamedResponse
    {
        abort_unless(Storage::exists($documentSubmission->file_path), 404);

        return Storage::download($documentSubmission->file_path, $documentSubmission->original_name);
    }
}
