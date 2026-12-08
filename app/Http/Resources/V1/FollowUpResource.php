<?php

namespace App\Http\Resources\V1;

use App\Domain\FollowUp\FollowUpLinks;
use App\Domain\FollowUp\FollowUps;
use App\Models\FollowUp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FollowUp
 */
class FollowUpResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'cause' => $this->cause->value,
            'cause_label' => $this->cause->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'urgent' => $this->isUrgent(FollowUps::urgentDays()),
            'reason' => $this->reason,
            'raised_at' => $this->raised_at->toIso8601String(),
            'school' => $this->school ? ['id' => $this->school->id, 'name' => $this->school->name] : null,
            'meeting' => $this->meeting ? [
                'id' => $this->meeting->id,
                'date' => $this->meeting->date->toDateString(),
                'time' => $this->meeting->timeLabel(),
                'status' => $this->meeting->status->value,
            ] : null,
            'meeting_date' => $this->meeting_date?->toDateString(),
            'group' => $this->group ? ['id' => $this->group->id, 'name' => $this->group->name] : null,
            'schedule_id' => $this->schedule_id,
            'source' => ['type' => $this->source_type, 'id' => $this->source_id, 'label' => $this->source_label],
            'links' => FollowUpLinks::for($this->resource),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'resolved_by' => $this->resolver?->name,
            'resolved_automatically' => $this->resolved_automatically,
            'resolution_note' => $this->resolution_note,
        ];
    }
}
