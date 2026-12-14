<?php

namespace App\Http\Controllers\Web\Owner;

use App\Domain\Procurement\ProcurementDecisions;
use App\Enums\ProcurementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApproveProcurementRequest;
use App\Http\Requests\Api\V1\ListOwnerProcurementRequest;
use App\Http\Requests\Api\V1\ProcurementReasonRequest;
use App\Models\ProcurementRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Keputusan Pengadaan Aset (OW-09).
 */
class PengadaanController extends Controller
{
    public function index(ListOwnerProcurementRequest $request): View
    {
        $status = $request->validated('status');

        return view('owner.pengadaan.index', [
            'requests' => ProcurementDecisions::query(['status' => $status])->paginate(20)->withQueryString(),
            'status' => $status,
            'pending' => ProcurementRequest::query()->where('status', ProcurementStatus::Submitted->value)->count(),
        ]);
    }

    public function show(ProcurementRequest $procurementRequest): View
    {
        $this->visible($procurementRequest)->load('items.type:id,name', 'items', 'attachments', 'decider:id,name', 'copiedFrom:id,number');

        return view('owner.pengadaan.show', [
            'r' => $procurementRequest,
            'receipt' => $procurementRequest->status === ProcurementStatus::Approved ? ProcurementDecisions::receipt($procurementRequest) : null,
            'received' => $procurementRequest->items->mapWithKeys(fn ($i) => [$i->id => $i->devices()->count()]),
        ]);
    }

    public function approve(ApproveProcurementRequest $request, ProcurementRequest $procurementRequest): RedirectResponse
    {
        ProcurementDecisions::approve($this->visible($procurementRequest), $request->validated());

        return to_route('owner.pengadaan.show', $procurementRequest)->with('status', "Pengajuan {$procurementRequest->number} disetujui.");
    }

    public function reject(ProcurementReasonRequest $request, ProcurementRequest $procurementRequest): RedirectResponse
    {
        ProcurementDecisions::reject($this->visible($procurementRequest), $request->validated('reason'));

        return to_route('owner.pengadaan.show', $procurementRequest)->with('status', "Pengajuan {$procurementRequest->number} ditolak.");
    }

    public function revoke(ProcurementReasonRequest $request, ProcurementRequest $procurementRequest): RedirectResponse
    {
        ProcurementDecisions::revoke($this->visible($procurementRequest), $request->validated('reason'));

        return to_route('owner.pengadaan.show', $procurementRequest)->with('status', "Keputusan atas {$procurementRequest->number} dibatalkan; pengajuan kembali Diajukan.");
    }

    public function attachment(ProcurementRequest $procurementRequest, int $attachment): StreamedResponse
    {
        $file = $this->visible($procurementRequest)->attachments()->findOrFail($attachment);
        abort_unless(Storage::exists($file->file_path), 404);

        return Storage::download($file->file_path, $file->original_name);
    }

    private function visible(ProcurementRequest $request): ProcurementRequest
    {
        abort_if($request->status === ProcurementStatus::Cancelled, 404);

        return $request;
    }
}
