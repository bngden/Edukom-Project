<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Inventory\DeviceIssues;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ConfirmDeviceIssueRequest;
use App\Http\Requests\Api\V1\DeviceIssueNoteRequest;
use App\Http\Requests\Api\V1\ListDeviceIssuesRequest;
use App\Http\Requests\Api\V1\StoreDeviceIssueRequest;
use App\Http\Resources\V1\DeviceIssueReportResource;
use App\Models\DeviceIssueReport;
use App\Models\RepairTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Laporan Kendala Perangkat (Admin)
 *
 * Verifikasi dan tindak lanjut laporan (AD-33). Hanya Admin; peran lain 403.
 */
class DeviceIssueReportController extends Controller
{
    /**
     * Daftar laporan
     *
     * Filter `status`, `school_id`, `from`, `to`, `priority=1` (belum diverifikasi dan melewati batas hari kerja). Menunggu verifikasi tampil lebih dulu.
     */
    public function index(ListDeviceIssuesRequest $request): AnonymousResourceCollection
    {
        return DeviceIssueReportResource::collection(DeviceIssues::query($request->validated())->paginate(25));
    }

    /**
     * Buat laporan (oleh Admin)
     *
     * Perangkat Tersedia/Terdistribusi menjadi Rusak sampai laporan diputuskan. Foto JPG/PNG maks. 5 MB.
     */
    public function store(StoreDeviceIssueRequest $request): JsonResponse
    {
        return (new DeviceIssueReportResource(DeviceIssues::report($request->validated(), $request->file('photo'))))->response()->setStatusCode(201);
    }

    /**
     * Detail laporan
     *
     * Memuat tiket perbaikan, penugasan terkait, dan riwayat status.
     */
    public function show(DeviceIssueReport $deviceIssueReport): DeviceIssueReportResource
    {
        return new DeviceIssueReportResource(DeviceIssues::detail($deviceIssueReport));
    }

    /**
     * Tolak laporan (alasan wajib); status perangkat dipulihkan
     */
    public function reject(DeviceIssueNoteRequest $request, DeviceIssueReport $deviceIssueReport): DeviceIssueReportResource
    {
        return new DeviceIssueReportResource(DeviceIssues::reject($deviceIssueReport, $request->validated('reason')));
    }

    /**
     * Konfirmasi kerusakan
     *
     * Perangkat menjadi Perbaikan dan terbentuk tiket untuk Teknisi.
     */
    public function confirm(ConfirmDeviceIssueRequest $request, DeviceIssueReport $deviceIssueReport): DeviceIssueReportResource
    {
        return new DeviceIssueReportResource(DeviceIssues::confirmDamage($deviceIssueReport, $request->validated('note')));
    }

    /**
     * Tutup laporan bukan kerusakan (catatan tindak lanjut wajib)
     */
    public function close(DeviceIssueNoteRequest $request, DeviceIssueReport $deviceIssueReport): DeviceIssueReportResource
    {
        return new DeviceIssueReportResource(DeviceIssues::closeNonDamage($deviceIssueReport, $request->validated('reason')));
    }

    /**
     * Konfirmasi tiket Tidak Dapat Diperbaiki; perangkat menjadi Nonaktif
     */
    public function confirmUnrepairable(RepairTicket $repairTicket): DeviceIssueReportResource
    {
        DeviceIssues::confirmUnrepairable($repairTicket);

        return new DeviceIssueReportResource(DeviceIssues::detail($repairTicket->report));
    }

    /**
     * Unduh foto laporan
     */
    public function photo(DeviceIssueReport $deviceIssueReport): StreamedResponse
    {
        abort_unless(DeviceIssues::photo($deviceIssueReport), 404);

        return Storage::download($deviceIssueReport->photo_path);
    }
}
