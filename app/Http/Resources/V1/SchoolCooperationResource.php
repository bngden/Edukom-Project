<?php

namespace App\Http\Resources\V1;

use App\Models\SchoolCooperation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SchoolCooperation
 */
class SchoolCooperationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status();

        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'academic_year' => $this->academic_year,
            'semester_scope' => $this->semester_scope->value,
            'semester_scope_label' => $this->semester_scope->label(),
            'period_label' => $this->periodLabel(),
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'pic_name' => $this->pic_name,
            'pic_phone' => $this->pic_phone,
            'status' => $status->value,
            'status_label' => $status->label(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'mou_count' => $this->whenCounted('mous'),
            'mous' => SchoolMouResource::collection($this->whenLoaded('mous')),
        ];
    }
}
