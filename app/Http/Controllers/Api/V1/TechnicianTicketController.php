<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Repair\RepairTickets;
use App\Domain\Repair\TechnicianTickets;
use App\Enums\RepairTicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Technician\StartTicketRequest;
use App\Http\Requests\Technician\StoreActionRequest;
use App\Http\Requests\Technician\StorePartRequest;
use App\Http\Requests\Technician\UnrepairableRequest;
use App\Http\Requests\Technician\UpdateTicketRequest;
use App\Http\Resources\V1\TechnicianTicketResource;
use App\Models\RepairTicket;
use App\Models\RepairTicketAction;
use App\Models\RepairTicketPart;
use Illuminate\Http\JsonResponse;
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
     * Selesaikan perbaikan
     *
     * Dikerjakan → Selesai Diperbaiki; perangkat menjadi Tersedia, laporan kendala ditutup, Admin dan pelapor diberi tahu. Tiket yang selesai terkunci (tidak ada buka kembali).
     * Ditolak 422 `DEVICE_NOT_AT_OFFICE` bila perangkat di sekolah, 422 bila belum ada tindakan atau tanggal selesai, 409 `TICKET_NOT_IN_PROGRESS` bila bukan Dikerjakan.
     */
    public function complete(RepairTicket $repairTicket): TechnicianTicketResource
    {
        return $this->resource(RepairTickets::complete($repairTicket));
    }

    /**
     * Ajukan Tidak Dapat Diperbaiki
     *
     * Dikerjakan → Diajukan Tidak Dapat Diperbaiki; Admin memutuskan. Perangkat tetap Perbaikan sampai Admin mengonfirmasi.
     *
     * @bodyParam reason string required Alasan (5–1000 karakter). Example: Papan induk korslet, biaya melebihi nilai perangkat.
     */
    public function unrepairable(UnrepairableRequest $request, RepairTicket $repairTicket): TechnicianTicketResource
    {
        return $this->resource(RepairTickets::requestUnrepairable($repairTicket, $request->validated('reason')));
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

    /**
     * Mulai dikerjakan
     *
     * Dibuka → Dikerjakan. Ditolak 422 `DEVICE_NOT_AT_OFFICE` bila perangkat masih di sekolah, 422 `TICKET_NOT_OPEN` bila status bukan Terbuka.
     *
     * @bodyParam started_at string Tanggal mulai (Y-m-d, tidak di masa depan); bawaan hari ini. Example: 2026-12-19
     */
    public function start(StartTicketRequest $request, RepairTicket $repairTicket): TechnicianTicketResource
    {
        return $this->resource(RepairTickets::start($repairTicket, $request->validated('started_at')));
    }

    /**
     * Ubah tanggal dan biaya
     *
     * Hanya saat Dikerjakan. Biaya dalam rupiah (bilangan bulat ≥ 0); `null` mengosongkan.
     *
     * @bodyParam started_at string Tanggal mulai. Example: 2026-12-19
     * @bodyParam finished_at string Tanggal selesai (≥ tanggal mulai, tidak di masa depan). Example: 2026-12-20
     * @bodyParam cost integer Biaya perbaikan (rupiah). Example: 350000
     */
    public function update(UpdateTicketRequest $request, RepairTicket $repairTicket): TechnicianTicketResource
    {
        return $this->resource(RepairTickets::update($repairTicket, $request->validated()));
    }

    /**
     * Catat tindakan perbaikan
     *
     * @bodyParam performed_on string required Tanggal tindakan. Example: 2026-12-19
     * @bodyParam description string required Uraian tindakan. Example: Ganti panel layar
     */
    public function addAction(StoreActionRequest $request, RepairTicket $repairTicket): JsonResponse
    {
        RepairTickets::addAction($repairTicket, $request->validated('performed_on'), $request->validated('description'));

        return $this->resource($repairTicket)->response()->setStatusCode(201);
    }

    /**
     * Hapus tindakan (koreksi salah ketik; hanya saat Dikerjakan, tercatat di audit)
     */
    public function removeAction(RepairTicket $repairTicket, RepairTicketAction $action): TechnicianTicketResource
    {
        RepairTickets::removeAction($repairTicket, $action);

        return $this->resource($repairTicket);
    }

    /**
     * Catat suku cadang
     *
     * @bodyParam name string required Nama suku cadang. Example: Panel LCD 14"
     * @bodyParam quantity integer required Jumlah (≥ 1). Example: 1
     * @bodyParam note string Catatan. Example: Original
     */
    public function addPart(StorePartRequest $request, RepairTicket $repairTicket): JsonResponse
    {
        RepairTickets::addPart($repairTicket, $request->validated('name'), (int) $request->validated('quantity'), $request->validated('note'));

        return $this->resource($repairTicket)->response()->setStatusCode(201);
    }

    /**
     * Hapus suku cadang (koreksi; hanya saat Dikerjakan, tercatat di audit)
     */
    public function removePart(RepairTicket $repairTicket, RepairTicketPart $part): TechnicianTicketResource
    {
        RepairTickets::removePart($repairTicket, $part);

        return $this->resource($repairTicket);
    }

    private function resource(RepairTicket $ticket): TechnicianTicketResource
    {
        return new TechnicianTicketResource(TechnicianTickets::detail($ticket->refresh()));
    }
}
