<?php

namespace App\Domain\Repair;

use App\Domain\Audit\Audit;
use App\Domain\Inventory\DeviceIssues;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Enums\DeviceStatus;
use App\Enums\RepairTicketStatus;
use App\Exceptions\ApiException;
use App\Models\Device;
use App\Models\RepairTicket;
use App\Models\RepairTicketAction;
use App\Models\RepairTicketPart;
use App\Notifications\EdukomNotification;
use Illuminate\Support\Facades\DB;

/**
 * Penanganan perbaikan oleh Teknisi (TK-02). Setiap perubahan mengunci baris tiket (REL-03) dan dicatat pada audit.
 * Penyelesaian dan pengajuan Tidak Dapat Diperbaiki (TK-03) ada di sini juga; keputusan Admin ada di `DeviceIssues::confirmUnrepairable`.
 */
class RepairTickets
{
    /**
     * Mulai menangani: Dibuka → Dikerjakan. Hanya bila perangkat sudah berada di kantor (AC-TK-02.1).
     */
    public static function start(RepairTicket $ticket, ?string $startedOn = null): RepairTicket
    {
        return DB::transaction(function () use ($ticket, $startedOn) {
            $ticket = self::locked($ticket);
            if ($ticket->status !== RepairTicketStatus::Open) {
                throw ApiException::rejected('Hanya tiket berstatus Terbuka yang dapat mulai dikerjakan.', 'TICKET_NOT_OPEN');
            }
            $device = Device::query()->lockForUpdate()->findOrFail($ticket->device_id);
            if ($device->school_id !== null) {
                throw ApiException::rejected('Perangkat belum berada di kantor. Tunggu Kurir menjemput perangkat dari sekolah.', 'DEVICE_NOT_AT_OFFICE');
            }

            $startedOn ??= now()->toDateString();
            $ticket->forceFill([
                'status' => RepairTicketStatus::InProgress, 'handled_by' => auth()->id(), 'started_at' => $startedOn,
                'arrived_at_office_at' => $ticket->arrived_at_office_at ?? now(),
            ])->save();
            $ticket->recordChange(RepairTicketStatus::Open, RepairTicketStatus::InProgress);
            Audit::record('repair_ticket.started', $ticket, ['status' => 'open'], ['status' => 'in_progress', 'started_at' => $startedOn]);
            Notifier::send(Recipients::admins(), new EdukomNotification('repair_ticket.in_progress', 'Perangkat sedang diperbaiki', "{$ticket->number}: {$device->asset_code} mulai dikerjakan Teknisi.", 'repair_ticket', $ticket->id, '/admin/laporan-kendala'));

            return $ticket;
        });
    }

    /**
     * Ubah tanggal mulai, tanggal selesai, dan biaya (AC-TK-02.2). Hanya kolom yang dikirim yang diubah; `null` mengosongkan.
     *
     * @param  array{started_at?: ?string, finished_at?: ?string, cost?: ?int}  $data
     */
    public static function update(RepairTicket $ticket, array $data): RepairTicket
    {
        return DB::transaction(function () use ($ticket, $data) {
            $ticket = self::lockedInProgress($ticket);
            $data = array_intersect_key($data, array_flip(['started_at', 'finished_at', 'cost']));

            $start = array_key_exists('started_at', $data) ? $data['started_at'] : $ticket->started_at?->toDateString();
            $end = array_key_exists('finished_at', $data) ? $data['finished_at'] : $ticket->finished_at?->toDateString();
            if ($start === null) {
                throw ApiException::validation('Tanggal mulai tidak boleh dikosongkan.', ['started_at' => ['Tanggal mulai wajib diisi.']]);
            }
            if ($end !== null && $end < $start) {
                throw ApiException::validation('Tanggal selesai tidak boleh sebelum tanggal mulai.', ['finished_at' => ['Tanggal selesai tidak boleh sebelum tanggal mulai.']]);
            }

            $before = $ticket->only(array_keys($data));
            $ticket->forceFill($data)->save();
            $norm = fn (array $a) => array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v, $a);
            $b = $norm($before);
            $a = $norm($ticket->only(array_keys($data)));
            if ($b != $a) {
                Audit::record('repair_ticket.updated', $ticket, $b, $a);
            }

            return $ticket;
        });
    }

    public static function addAction(RepairTicket $ticket, string $performedOn, string $description): RepairTicketAction
    {
        return DB::transaction(function () use ($ticket, $performedOn, $description) {
            $ticket = self::lockedInProgress($ticket);
            $action = $ticket->actions()->create(['performed_on' => $performedOn, 'description' => trim($description), 'technician_id' => auth()->id()]);
            $ticket->touch();
            Audit::record('repair_ticket.updated', $ticket, null, ['Tindakan ditambah' => $performedOn.': '.$action->description]);

            return $action;
        });
    }

    public static function removeAction(RepairTicket $ticket, RepairTicketAction $action): void
    {
        DB::transaction(function () use ($ticket, $action) {
            $ticket = self::lockedInProgress($ticket);
            abort_unless($action->repair_ticket_id === $ticket->id, 404);
            $action->delete();
            $ticket->touch();
            Audit::record('repair_ticket.updated', $ticket, ['Tindakan dihapus' => $action->performed_on->toDateString().': '.$action->description], null);
        });
    }

    public static function addPart(RepairTicket $ticket, string $name, int $quantity, ?string $note = null): RepairTicketPart
    {
        return DB::transaction(function () use ($ticket, $name, $quantity, $note) {
            $ticket = self::lockedInProgress($ticket);
            $part = $ticket->parts()->create(['name' => trim($name), 'quantity' => $quantity, 'note' => filled($note) ? trim($note) : null, 'technician_id' => auth()->id()]);
            $ticket->touch();
            Audit::record('repair_ticket.updated', $ticket, null, ['Suku cadang ditambah' => "{$part->name} × {$part->quantity}"]);

            return $part;
        });
    }

    public static function removePart(RepairTicket $ticket, RepairTicketPart $part): void
    {
        DB::transaction(function () use ($ticket, $part) {
            $ticket = self::lockedInProgress($ticket);
            abort_unless($part->repair_ticket_id === $ticket->id, 404);
            $part->delete();
            $ticket->touch();
            Audit::record('repair_ticket.updated', $ticket, ['Suku cadang dihapus' => "{$part->name} × {$part->quantity}"], null);
        });
    }

    /**
     * Selesaikan perbaikan: tiket → Selesai Diperbaiki, perangkat → Tersedia, laporan kendala → Ditutup (AC-TK-03.1, 03.2).
     * Syarat: tiket Dikerjakan, perangkat di kantor, minimal satu tindakan, tanggal selesai terisi.
     */
    public static function complete(RepairTicket $ticket): RepairTicket
    {
        return DB::transaction(function () use ($ticket) {
            $ticket = self::lockedInProgress($ticket);
            $device = Device::query()->lockForUpdate()->findOrFail($ticket->device_id);
            if ($device->school_id !== null) {
                throw ApiException::rejected('Perangkat tidak berada di kantor, perbaikan belum dapat diselesaikan.', 'DEVICE_NOT_AT_OFFICE');
            }
            if (! $ticket->actions()->exists()) {
                throw ApiException::validation('Catat minimal satu tindakan perbaikan sebelum menyelesaikan tiket.', ['actions' => ['Catat minimal satu tindakan perbaikan sebelum menyelesaikan tiket.']]);
            }
            if ($ticket->finished_at === null) {
                throw ApiException::validation('Isi tanggal selesai sebelum menyelesaikan tiket.', ['finished_at' => ['Isi tanggal selesai sebelum menyelesaikan tiket.']]);
            }

            $ticket->forceFill(['status' => RepairTicketStatus::Repaired, 'closed_at' => now(), 'handling_days' => self::handlingDays($ticket)])->save();
            $ticket->recordChange(RepairTicketStatus::InProgress, RepairTicketStatus::Repaired);
            Audit::record('repair_ticket.completed', $ticket, ['status' => 'in_progress'], ['status' => 'repaired', 'handling_days' => $ticket->handling_days, 'cost' => $ticket->cost]);

            $from = $device->status;
            $device->forceFill(['status' => DeviceStatus::Available])->save();
            Audit::record('device.status_changed', $device, ['status' => $from->value], ['status' => DeviceStatus::Available->value], 'Perbaikan selesai');

            DeviceIssues::closeAfterRepair($ticket);
            Notifier::send(Recipients::admins(), new EdukomNotification('repair_ticket.completed', 'Perangkat siap dipakai', "{$ticket->number}: {$device->asset_code} selesai diperbaiki dan berstatus Tersedia.", 'repair_ticket', $ticket->id, '/admin/laporan-kendala'));

            return $ticket;
        });
    }

    /**
     * Ajukan Tidak Dapat Diperbaiki dengan alasan; menunggu konfirmasi Admin (AC-TK-03.3).
     */
    public static function requestUnrepairable(RepairTicket $ticket, string $reason): RepairTicket
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan perangkat tidak dapat diperbaiki.']]);
        }

        return DB::transaction(function () use ($ticket, $reason) {
            self::lockedInProgress($ticket);

            return DeviceIssues::proposeUnrepairable($ticket, $reason);
        });
    }

    /**
     * Lama penanganan dalam hari kalender: tanggal selesai − tanggal perangkat tiba di kantor (AC-TK-02.3). Dihitung, bukan diketik.
     */
    public static function handlingDays(RepairTicket $ticket): ?int
    {
        if ($ticket->handling_days !== null) {
            return $ticket->handling_days;
        }
        if ($ticket->finished_at === null || $ticket->arrived_at_office_at === null) {
            return null;
        }

        return max(0, (int) $ticket->arrived_at_office_at->timezone(config('app.timezone'))->startOfDay()->diffInDays($ticket->finished_at->startOfDay()));
    }

    private static function locked(RepairTicket $ticket): RepairTicket
    {
        return RepairTicket::query()->lockForUpdate()->findOrFail($ticket->id);
    }

    private static function lockedInProgress(RepairTicket $ticket): RepairTicket
    {
        $ticket = self::locked($ticket);
        if ($ticket->status !== RepairTicketStatus::InProgress) {
            throw ApiException::conflict('Penanganan hanya dapat dicatat saat tiket berstatus Dikerjakan.', [], 'TICKET_NOT_IN_PROGRESS');
        }

        return $ticket;
    }
}
