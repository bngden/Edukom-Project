<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Inventory\DeviceIssues;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\IssueReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ConfirmDeviceIssueRequest;
use App\Http\Requests\Api\V1\DeviceIssueNoteRequest;
use App\Http\Requests\Api\V1\ListDeviceIssuesRequest;
use App\Http\Requests\Api\V1\StoreDeviceIssueRequest;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\RepairTicket;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Verifikasi laporan kendala perangkat (AD-33).
 */
class LaporanKendalaController extends Controller
{
    public function index(ListDeviceIssuesRequest $request): View
    {
        $filters = $request->validated();

        return view('admin.laporan-kendala', [
            'reports' => DeviceIssues::query($filters)->paginate(20)->withQueryString(),
            'filters' => $filters + ['status' => null, 'school_id' => null, 'from' => null, 'to' => null, 'priority' => null],
            'statuses' => IssueReportStatus::cases(),
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
            'categories' => DeviceReferences::options(DeviceReferenceKind::IssueCategory),
            'devices' => Device::query()->whereIn('status', [DeviceStatus::Available, DeviceStatus::Distributed])->orderBy('asset_code')->limit(500)->get(['id', 'asset_code', 'brand', 'model_name']),
        ]);
    }

    public function show(DeviceIssueReport $deviceIssueReport): View
    {
        return view('admin.laporan-kendala-detail', ['r' => DeviceIssues::detail($deviceIssueReport)]);
    }

    public function store(StoreDeviceIssueRequest $request): RedirectResponse
    {
        $report = DeviceIssues::report($request->validated(), $request->file('photo'));

        return to_route('admin.laporan-kendala.show', $report)->with('status', "Laporan {$report->number} dibuat.");
    }

    public function reject(DeviceIssueNoteRequest $request, DeviceIssueReport $deviceIssueReport): RedirectResponse
    {
        DeviceIssues::reject($deviceIssueReport, $request->validated('reason'));

        return back()->with('status', 'Laporan ditolak.');
    }

    public function confirm(ConfirmDeviceIssueRequest $request, DeviceIssueReport $deviceIssueReport): RedirectResponse
    {
        DeviceIssues::confirmDamage($deviceIssueReport, $request->validated('note'));

        return back()->with('status', 'Kerusakan dikonfirmasi dan tiket perbaikan dibuat.');
    }

    public function close(DeviceIssueNoteRequest $request, DeviceIssueReport $deviceIssueReport): RedirectResponse
    {
        DeviceIssues::closeNonDamage($deviceIssueReport, $request->validated('reason'));

        return back()->with('status', 'Laporan ditutup.');
    }

    public function confirmUnrepairable(RepairTicket $repairTicket): RedirectResponse
    {
        DeviceIssues::confirmUnrepairable($repairTicket);

        return back()->with('status', 'Perangkat dinonaktifkan sebagai tidak dapat diperbaiki.');
    }

    public function photo(DeviceIssueReport $deviceIssueReport): StreamedResponse
    {
        abort_unless(DeviceIssues::photo($deviceIssueReport), 404);

        return Storage::download($deviceIssueReport->photo_path);
    }
}
