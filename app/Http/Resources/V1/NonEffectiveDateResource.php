<?php

namespace App\Http\Resources\V1;

use App\Domain\Calendar\ClockTime;
use App\Models\NonEffectiveDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin NonEffectiveDate
 */
class NonEffectiveDateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'description' => $this->description,
            'source' => $this->source,
            'scope' => $this->scope->value,
            'scope_label' => $this->scope->label(),
            'grades' => $this->whenLoaded('targets', fn () => $this->grades()),
            'class_ids' => $this->whenLoaded('targets', fn () => $this->classIds()),
            'all_day' => $this->isAllDay(),
            'starts_at' => $this->starts_at === null ? null : ClockTime::format($this->starts_at),
            'ends_at' => $this->ends_at === null ? null : ClockTime::format($this->ends_at),
            'time_label' => $this->timeLabel(),
        ];
    }
}
