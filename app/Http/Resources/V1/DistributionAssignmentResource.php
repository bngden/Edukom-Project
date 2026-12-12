<?php

namespace App\Http\Resources\V1;

use App\Models\DistributionAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DistributionAssignment
 */
class DistributionAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'kind' => $this->kind->value,
            'kind_label' => $this->kind->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'school' => ['id' => $this->school_id, 'name' => $this->school?->name],
            'courier' => ['id' => $this->courier_id, 'name' => $this->courier?->name],
            'scheduled_at' => $this->scheduled_at->toIso8601String(),
            'window_starts_at' => $this->window_starts_at?->toIso8601String(),
            'window_ends_at' => $this->window_ends_at?->toIso8601String(),
            'note' => $this->note,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'schedule_changed' => $this->schedule_changed_at !== null,
            'schedule_change_note' => $this->schedule_change_note,
            'units_total' => $this->units_total ?? null,
            'units_scanned' => $this->units_scanned ?? null,
            'meetings' => $this->whenLoaded('meetings', fn () => $this->meetings->map(fn ($m) => [
                'id' => $m->id, 'date' => $m->date->toDateString(), 'starts_at' => substr((string) $m->starts_at, 0, 5), 'ends_at' => substr((string) $m->ends_at, 0, 5), 'group' => $m->group?->name, 'status' => $m->status->value,
            ])->values()),
            'units' => $this->whenLoaded('units', fn () => $this->units->map(fn ($u) => [
                'id' => $u->id, 'device_id' => $u->device_id, 'asset_code' => $u->device?->asset_code, 'type' => $u->device?->type?->name,
                'status' => $u->status->value, 'status_label' => $u->status->label(), 'scanned_at' => $u->scanned_at?->toIso8601String(),
                'has_photo' => $u->photo_path !== null, 'location_ok' => $u->location_ok, 'note' => $u->check_note,
                'lost_confirmed_at' => $u->lost_confirmed_at?->toIso8601String(), 'lost_reason' => $u->lost_reason,
            ])->values()),
        ];
    }
}
