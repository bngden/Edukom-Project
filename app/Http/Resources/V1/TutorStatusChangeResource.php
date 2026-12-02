<?php

namespace App\Http\Resources\V1;

use App\Models\TutorStatusChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TutorStatusChange
 */
class TutorStatusChangeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'effective_from' => $this->effective_from->toDateString(),
            'reason_code' => $this->reason_code?->value,
            'reason_label' => $this->reason_code?->label(),
            'reason_note' => $this->reason_note,
            'return_on' => $this->return_on?->toDateString(),
            'created_by' => $this->whenLoaded('author', fn () => $this->author?->name),
        ];
    }
}
