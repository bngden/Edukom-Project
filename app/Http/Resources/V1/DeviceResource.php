<?php

namespace App\Http\Resources\V1;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Device
 */
class DeviceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset_code' => $this->asset_code,
            'device_type' => ['id' => $this->device_type_id, 'name' => $this->whenLoaded('type', fn () => $this->type->name)],
            'brand' => $this->brand,
            'model_name' => $this->model_name,
            'serial_number' => $this->serial_number,
            'acquired_on' => $this->acquired_on?->toDateString(),
            'condition' => $this->condition->value,
            'condition_label' => $this->condition->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'location' => ['school_id' => $this->school_id, 'label' => $this->locationLabel()],
            'notes' => $this->notes,
            'deactivated_at' => $this->deactivated_at?->toIso8601String(),
        ];
    }
}
