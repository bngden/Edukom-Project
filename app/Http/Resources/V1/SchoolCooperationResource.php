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
            'period_label' => $this->periodLabel(),
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'device_source' => $this->device_source->value,
            'device_source_label' => $this->device_source->label(),
            'needs_device_delivery' => $this->device_source->needsDeviceDelivery(),
            'document_number' => $this->document_number,
            'note' => $this->note,
            'status' => $status->value,
            'status_label' => $status->label(),
            // Penanda MoU Belum Diunggah (AC-AD-01.8).
            'mou_missing' => $this->mouMissing(),
            'mou_count' => $this->whenCounted('mous'),
            'mous' => SchoolMouResource::collection($this->whenLoaded('mous')),
        ];
    }
}
