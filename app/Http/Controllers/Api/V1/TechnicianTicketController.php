<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Repair\TechnicianTickets;
use App\Enums\RepairTicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\TechnicianTicketResource;
use App\Models\RepairTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Tiket Perbaikan (Teknisi)
 *
 * Tiket perbaikan dari laporan kendala yang dikonfirmasi Admin (TK-01). Hanya Teknisi; peran lain 403.
 */
class TechnicianTicketController extends Controller
{
    /**
     * Daftar tiket
     *
     * Tanpa `status`, hanya tiket aktif (open, in_progress, unrepairable_proposed). `status=all` memuat semua.
     *
     * @queryParam status string open, in_progress, repaired, unrepairable_proposed, unrepairable, atau all. Example: open
     * @queryParam from string Tanggal tiket dibuka, dari (Y-m-d). Example: 2026-12-01
     * @queryParam to string Tanggal tiket dibuka, sampai (Y-m-d). Example: 2026-12-31
     * @queryParam device string Sebagian kode aset atau nama jenis perangkat. Example: EDK-
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'in:all,'.implode(',', array_map(fn ($s) => $s->value, RepairTicketStatus::cases()))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'device' => ['nullable', 'string', 'max:60'],
        ]);

        return TechnicianTicketResource::collection(TechnicianTickets::query($filters)->paginate(20)->withQueryString());
    }

    /**
     * Rincian tiket
     *
     * Memuat laporan, pelapor (nama dan peran), riwayat status, dan riwayat perbaikan sebelumnya pada perangkat yang sama.
     */
    public function show(RepairTicket $repairTicket): TechnicianTicketResource
    {
        return new TechnicianTicketResource(TechnicianTickets::detail($repairTicket));
    }

    /**
     * Foto kerusakan
     */
    public function photo(RepairTicket $repairTicket): StreamedResponse
    {
        $path = TechnicianTickets::photoPath($repairTicket->load('report:id,photo_path'));
        abort_unless($path, 404);

        return Storage::response($path, null, ['Cache-Control' => 'private, max-age=0, no-store']);
    }
}
