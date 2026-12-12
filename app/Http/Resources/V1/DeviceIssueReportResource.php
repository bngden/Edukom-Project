<?php

namespace App\Http\Resources\V1;

use App\Domain\Inventory\DeviceIssues;
use App\Models\DeviceIssueReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DeviceIssueReport
 */
class DeviceIssueReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'overdue' => DeviceIssues::isOverdue($this->resource),
            'device' => ['id' => $this->device_id, 'asset_code' => $this->device?->asset_code, 'type' => $this->device?->type?->name, 'status' => $this->device?->status->value],
            'school' => $this->school_id ? ['id' => $this->school_id, 'name' => $this->school?->name] : null,
            'reporter' => ['id' => $this->reporter_id, 'name' => $this->reporter?->name, 'role' => $this->reporter_role],
            'category' => ['id' => $this->category_id, 'name' => $this->category?->name],
            'description' => $this->description,
            'has_photo' => $this->photo_path !== null,
            'reported_at' => $this->reported_at->toIso8601String(),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'decision_note' => $this->decision_note,
            'ticket' => $this->whenLoaded('ticket', fn () => $this->ticket ? ['id' => $this->ticket->id, 'number' => $this->ticket->number, 'status' => $this->ticket->status->value, 'status_label' => $this->ticket->status->label(), 'technician_note' => $this->ticket->technician_note] : null),
            'events' => $this->whenLoaded('events', fn () => $this->events->map(fn ($e) => ['event' => $e->event, 'device_status' => $e->device_status, 'note' => $e->note, 'occurred_at' => $e->occurred_at->toIso8601String()])->values()),
            'assignments' => $this->whenLoaded('assignments', fn () => $this->assignments->map(fn ($a) => ['id' => $a->id, 'number' => $a->number, 'kind' => $a->kind->value, 'status' => $a->status->value])->values()),
        ];
    }
}
