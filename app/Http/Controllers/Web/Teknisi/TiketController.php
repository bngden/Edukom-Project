<?php

namespace App\Http\Controllers\Web\Teknisi;

use App\Domain\Repair\RepairTickets;
use App\Domain\Repair\TechnicianTickets;
use App\Enums\RepairTicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Technician\StartTicketRequest;
use App\Http\Requests\Technician\StoreActionRequest;
use App\Http\Requests\Technician\StorePartRequest;
use App\Http\Requests\Technician\UnrepairableRequest;
use App\Http\Requests\Technician\UpdateTicketRequest;
use App\Models\RepairTicket;
use App\Models\RepairTicketAction;
use App\Models\RepairTicketPart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Daftar dan rincian tiket perbaikan untuk Teknisi (TK-01). Penanganan (TK-02) memakai domain `RepairTickets` yang sama dengan API; penyelesaian dan pengajuan Tidak Dapat Diperbaiki (TK-03) juga lewat `RepairTickets`.
 */
class TiketController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'in:all,'.implode(',', array_map(fn ($s) => $s->value, RepairTicketStatus::cases()))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'device' => ['nullable', 'string', 'max:60'],
        ], [], ['from' => 'tanggal awal', 'to' => 'tanggal akhir', 'device' => 'perangkat']);

        return view('teknisi.tiket', [
            'filters' => $filters + ['status' => null, 'from' => null, 'to' => null, 'device' => null],
            'statuses' => RepairTicketStatus::cases(),
            'tickets' => TechnicianTickets::query($filters)->paginate(15)->withQueryString(),
        ]);
    }

    public function show(RepairTicket $repairTicket): View
    {
        $ticket = TechnicianTickets::detail($repairTicket);

        return view('teknisi.tiket-detail', [
            't' => $ticket,
            'handlingDays' => RepairTickets::handlingDays($ticket),
            'awaitingPickup' => TechnicianTickets::awaitingPickup($ticket),
            'timeline' => TechnicianTickets::timeline($ticket),
            'previous' => TechnicianTickets::previousRepairs($ticket),
            'hasPhoto' => TechnicianTickets::photoPath($ticket) !== null,
        ]);
    }

    public function photo(RepairTicket $repairTicket): StreamedResponse
    {
        $path = TechnicianTickets::photoPath($repairTicket->load('report:id,photo_path'));
        abort_unless($path, 404);

        return Storage::response($path, null, ['Cache-Control' => 'private, max-age=0, no-store']);
    }

    public function start(StartTicketRequest $request, RepairTicket $repairTicket): RedirectResponse
    {
        RepairTickets::start($repairTicket, $request->validated('started_at'));

        return $this->back($repairTicket, 'Tiket mulai dikerjakan. Admin diberi tahu.');
    }

    public function update(UpdateTicketRequest $request, RepairTicket $repairTicket): RedirectResponse
    {
        RepairTickets::update($repairTicket, $request->validated());

        return $this->back($repairTicket, 'Tanggal dan biaya tersimpan.');
    }

    public function addAction(StoreActionRequest $request, RepairTicket $repairTicket): RedirectResponse
    {
        RepairTickets::addAction($repairTicket, $request->validated('performed_on'), $request->validated('description'));

        return $this->back($repairTicket, 'Tindakan perbaikan dicatat.');
    }

    public function removeAction(RepairTicket $repairTicket, RepairTicketAction $action): RedirectResponse
    {
        RepairTickets::removeAction($repairTicket, $action);

        return $this->back($repairTicket, 'Tindakan dihapus.');
    }

    public function addPart(StorePartRequest $request, RepairTicket $repairTicket): RedirectResponse
    {
        RepairTickets::addPart($repairTicket, $request->validated('name'), (int) $request->validated('quantity'), $request->validated('note'));

        return $this->back($repairTicket, 'Suku cadang dicatat.');
    }

    public function removePart(RepairTicket $repairTicket, RepairTicketPart $part): RedirectResponse
    {
        RepairTickets::removePart($repairTicket, $part);

        return $this->back($repairTicket, 'Suku cadang dihapus.');
    }

    public function complete(RepairTicket $repairTicket): RedirectResponse
    {
        RepairTickets::complete($repairTicket);

        return $this->back($repairTicket, 'Perbaikan selesai. Perangkat kembali Tersedia dan Admin diberi tahu.');
    }

    public function unrepairable(UnrepairableRequest $request, RepairTicket $repairTicket): RedirectResponse
    {
        RepairTickets::requestUnrepairable($repairTicket, $request->validated('reason'));

        return $this->back($repairTicket, 'Pengajuan dikirim. Menunggu konfirmasi Admin.');
    }

    private function back(RepairTicket $ticket, string $message): RedirectResponse
    {
        return redirect()->route('teknisi.tiket.show', $ticket)->with('status', $message);
    }
}
