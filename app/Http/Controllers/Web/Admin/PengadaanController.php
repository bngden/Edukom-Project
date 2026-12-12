<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Procurement\ProcurementRequests;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\ProcurementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelProcurementRequest;
use App\Http\Requests\Api\V1\ListProcurementRequestsRequest;
use App\Http\Requests\Api\V1\StoreProcurementRequest;
use App\Http\Requests\Api\V1\UpdateProcurementRequest;
use App\Models\ProcurementRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengajuan Pengadaan Aset (AD-29).
 */
class PengadaanController extends Controller
{
    public function index(ListProcurementRequestsRequest $request): View
    {
        $filters = $request->validated();

        return view('admin.pengadaan', [
            'requests' => ProcurementRequests::query($filters)->paginate(20)->withQueryString(),
            'filters' => $filters + ['status' => null, 'device_type_id' => null, 'from' => null, 'to' => null],
            'types' => DeviceReferences::options(DeviceReferenceKind::DeviceType),
            'allTypes' => DeviceReferences::listing(DeviceReferenceKind::DeviceType),
            'statuses' => ProcurementStatus::cases(),
        ]);
    }

    public function store(StoreProcurementRequest $request): RedirectResponse
    {
        $created = ProcurementRequests::create($request->validated(), $request->file('attachments', []));

        return to_route('admin.pengadaan')->with('status', "Pengajuan {$created->number} dikirim ke Owner.")
            ->with('warnings', array_column(ProcurementRequests::warnings($created->items->pluck('device_type_id')->all(), $created->id), 'message'));
    }

    public function update(UpdateProcurementRequest $request, ProcurementRequest $procurementRequest): RedirectResponse
    {
        ProcurementRequests::update($procurementRequest, $request->validated(), $request->file('attachments', []));

        return back()->with('status', "Pengajuan {$procurementRequest->number} disimpan.");
    }

    public function cancel(CancelProcurementRequest $request, ProcurementRequest $procurementRequest): RedirectResponse
    {
        ProcurementRequests::cancel($procurementRequest, $request->validated('reason'));

        return back()->with('status', "Pengajuan {$procurementRequest->number} dibatalkan.");
    }

    public function copy(ProcurementRequest $procurementRequest): RedirectResponse
    {
        $copy = ProcurementRequests::copyRejected($procurementRequest);

        return to_route('admin.pengadaan')->with('status', "Pengajuan {$copy->number} dibuat dari salinan {$procurementRequest->number}.");
    }

    public function attachment(ProcurementRequest $procurementRequest, int $attachment): StreamedResponse
    {
        $file = $procurementRequest->attachments()->findOrFail($attachment);
        abort_unless(Storage::exists($file->file_path), 404);

        return Storage::download($file->file_path, $file->original_name);
    }
}
