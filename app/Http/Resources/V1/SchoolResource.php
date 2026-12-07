<?php

namespace App\Http\Resources\V1;

use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin School
 */
class SchoolResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'npsn' => $this->npsn,
            'address' => $this->address,
            'regency' => $this->regency,
            'contact_phone' => $this->contact_phone,
            'pic_name' => $this->pic_name,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'geofence_radius_m' => $this->geofence_radius_m,
            'has_location' => $this->latitude !== null && $this->longitude !== null,
            'requires_physical_sheet' => $this->requires_physical_sheet,
            'is_active' => $this->is_active,
            'status_label' => $this->is_active ? 'Aktif' : 'Nonaktif',
            'deactivated_at' => $this->deactivated_at?->toIso8601String(),
            'active_cooperation' => $this->whenLoaded(
                'cooperations',
                fn () => SchoolCooperationResource::make($this->cooperations->first(fn ($c) => $c->status()->value === 'active')),
            ),
            'cooperations' => SchoolCooperationResource::collection($this->whenLoaded('cooperations')),
        ];
    }
}
