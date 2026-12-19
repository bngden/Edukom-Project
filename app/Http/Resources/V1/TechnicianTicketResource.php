<?php

namespace App\Http\Resources\V1;

use App\Domain\Repair\RepairTickets;
use App\Domain\Repair\TechnicianTickets;
use App\Models\RepairTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Tiket untuk Teknisi. Pelapor hanya nama dan peran; tidak memuat data siswa, sekolah selain nama/alamat lokasi,
 * maupun data penggajian (PRD TK-01 bagian 5).
 *
 * @mixin RepairTicket
 */
class TechnicianTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $detail = $this->relationLoaded('report') && $this->report?->relationLoaded('reporter');

        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'opened_at' => $this->created_at->toIso8601String(),
            'open_days' => TechnicianTickets::openDays($this->resource),
            'awaiting_pickup' => TechnicianTickets::awaitingPickup($this->resource),
            'device' => [
                'id' => $this->device->id, 'asset_code' => $this->device->asset_code, 'type' => $this->device->type?->name,
                'location' => $this->device->locationLabel(),
                'brand' => $this->when($detail, $this->device->brand), 'model' => $this->when($detail, $this->device->model_name),
                'serial_number' => $this->when($detail, $this->device->serial_number),
            ],
            'category' => $this->report?->category?->name,
            'report' => $this->when($detail, fn () => [
                'number' => $this->report->number, 'description' => $this->report->description, 'reported_at' => $this->report->reported_at->toIso8601String(),
                'reporter' => $this->report->reporter ? ['name' => $this->report->reporter->name, 'role' => $this->report->reporter->role->label()] : null,
                'has_photo' => $this->report->photo_path !== null,
                'photo_url' => $this->report->photo_path !== null ? route('api.v1.technician.tickets.photo', $this->id) : null,
            ]),
            'arrived_at_office_at' => $this->arrived_at_office_at?->toIso8601String(),
            'started_at' => $this->started_at?->toDateString(),
            'finished_at' => $this->finished_at?->toDateString(),
            'handling_days' => RepairTickets::handlingDays($this->resource),
            'cost' => $this->cost,
            'handled_by' => $this->handler?->name,
            'actions' => $this->when($detail, fn () => $this->actions->map(fn ($a) => ['id' => $a->id, 'performed_on' => $a->performed_on->toDateString(), 'description' => $a->description, 'technician' => $a->technician?->name])->all()),
            'parts' => $this->when($detail, fn () => $this->parts->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'quantity' => $p->quantity, 'note' => $p->note])->all()),
            'technician_note' => $this->when($detail, $this->technician_note),
            'timeline' => $this->when($detail, fn () => TechnicianTickets::timeline($this->resource)->map(fn ($r) => ['at' => $r['at']?->toIso8601String(), 'title' => $r['title'], 'note' => $r['note'], 'by' => $r['by']])->all()),
            'previous_repairs' => $this->when($detail, fn () => TechnicianTickets::previousRepairs($this->resource)->map(fn (RepairTicket $p) => [
                'number' => $p->number, 'status' => $p->status->value, 'status_label' => $p->status->label(), 'category' => $p->report?->category?->name,
                'opened_at' => $p->created_at->toIso8601String(), 'closed_at' => $p->decided_at?->toIso8601String(), 'technician_note' => $p->technician_note,
            ])->all()),
        ];
    }
}
