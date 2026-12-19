<?php

namespace App\Http\Controllers\Web\Teknisi;

use App\Domain\Repair\TechnicianTickets;
use App\Enums\RepairTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\RepairTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Daftar dan rincian tiket perbaikan untuk Teknisi (TK-01). Hanya baca; penanganan menyusul di TTK2/TTK3.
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
}
