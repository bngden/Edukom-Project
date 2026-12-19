<?php

namespace App\Domain\Repair;

use App\Enums\RepairTicketStatus;
use App\Models\RepairTicket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Sisi baca tiket perbaikan untuk Teknisi (TK-01). Semua Teknisi melihat semua tiket (keputusan PRD TK-01 bagian 10).
 * Perubahan status tiket tetap lewat `DeviceIssues` (dan kelas penanganan di TTK2/TTK3); kelas ini tidak mengubah data.
 */
class TechnicianTickets
{
    /** Status yang masih perlu ditangani; bawaan daftar (PRD TK-01 bagian 5). */
    public const ACTIVE = [RepairTicketStatus::Open, RepairTicketStatus::InProgress, RepairTicketStatus::UnrepairableProposed];

    /**
     * @param  array{status?: ?string, from?: ?string, to?: ?string, device?: ?string}  $filters  `status` kosong = tiket aktif, `all` = semua
     * @return Builder<RepairTicket>
     */
    public static function query(array $filters = []): Builder
    {
        $status = $filters['status'] ?? null;
        $device = trim((string) ($filters['device'] ?? ''));

        return RepairTicket::query()
            ->with(['device:id,asset_code,device_type_id,school_id,status,arrived_at_office_at', 'device.type:id,name', 'device.school:id,name',
                'report:id,category_id,reported_at', 'report.category:id,name'])
            ->when($status === null || $status === '', fn (Builder $q) => $q->whereIn('status', array_map(fn ($s) => $s->value, self::ACTIVE)))
            ->when($status !== null && $status !== '' && $status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->when(filled($filters['from'] ?? null), fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when(filled($filters['to'] ?? null), fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->when($device !== '', fn (Builder $q) => $q->whereHas('device', fn (Builder $d) => $d
                ->where('asset_code', 'like', '%'.self::escapeLike($device).'%')
                ->orWhereHas('type', fn (Builder $t) => $t->where('name', 'like', '%'.self::escapeLike($device).'%'))))
            ->orderByRaw("status in ('open', 'in_progress', 'unrepairable_proposed') desc")
            ->orderBy('created_at')->orderBy('id');
    }

    /**
     * Tiket yang perangkatnya masih di sekolah menunggu dijemput Kurir (AC-TK-01.3). Dihitung dari lokasi perangkat saat
     * ini, bukan kolom tersimpan, dan hanya untuk tiket yang belum selesai ditangani.
     */
    public static function awaitingPickup(RepairTicket $ticket): bool
    {
        return in_array($ticket->status, [RepairTicketStatus::Open, RepairTicketStatus::InProgress], true) && $ticket->device->school_id !== null;
    }

    /**
     * Rincian tiket: laporan, pelapor (nama dan peran saja), foto, dan riwayat status.
     */
    public static function detail(RepairTicket $ticket): RepairTicket
    {
        return $ticket->load([
            'device.type:id,name', 'device.school:id,name,address',
            'report.category:id,name,is_damage', 'report.reporter:id,name,role', 'report.school:id,name', 'report.events.user:id,name,role',
            'actions.technician:id,name', 'parts.technician:id,name', 'handler:id,name',
        ]);
    }

    /**
     * Riwayat status tiket dari tabel `repair_ticket_status_changes`, terlama di atas.
     *
     * @return Collection<int, array{at: mixed, title: string, note: ?string, by: ?string}>
     */
    public static function timeline(RepairTicket $ticket): Collection
    {
        return $ticket->statusChanges()->with('actor:id,name,role')->get()->map(fn ($c) => [
            'at' => $c->created_at,
            'title' => $c->from_status === null ? 'Tiket dibuka (kerusakan dikonfirmasi Admin)' : 'Status: '.$c->from_status->label().' → '.$c->to_status->label(),
            'note' => $c->note,
            'by' => $c->actor ? $c->actor->name.' ('.$c->actor->role->label().')' : null,
        ]);
    }

    /**
     * Riwayat perbaikan sebelumnya pada perangkat yang sama (tiket yang sudah selesai atau dinyatakan tidak dapat diperbaiki),
     * terbaru di atas, termasuk yang ditangani Teknisi lain (AC-TK-01.2).
     *
     * @return Collection<int, RepairTicket>
     */
    public static function previousRepairs(RepairTicket $ticket): Collection
    {
        return RepairTicket::query()->with(['report:id,category_id', 'report.category:id,name'])
            ->where('device_id', $ticket->device_id)->where('id', '!=', $ticket->id)
            ->whereIn('status', [RepairTicketStatus::Repaired, RepairTicketStatus::Unrepairable])
            ->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    /** Lama tiket terbuka dalam hari (tiket selesai dihitung sampai keputusan). */
    public static function openDays(RepairTicket $ticket): int
    {
        $end = $ticket->decided_at ?? (in_array($ticket->status, self::ACTIVE, true) ? now() : $ticket->updated_at);

        return (int) $ticket->created_at->startOfDay()->diffInDays($end->copy()->startOfDay());
    }

    /** Berkas foto kerusakan pada laporan sumber, bila ada. */
    public static function photoPath(RepairTicket $ticket): ?string
    {
        $path = $ticket->report?->photo_path;

        return $path && Storage::exists($path) ? $path : null;
    }

    private static function escapeLike(string $v): string
    {
        return addcslashes($v, '%_\\');
    }
}
