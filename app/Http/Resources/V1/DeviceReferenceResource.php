<?php

namespace App\Http\Resources\V1;

use App\Models\DeviceReferenceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `usage_count` diisi Domain pada daftar agar tidak menghitung per baris.
 *
 * @mixin DeviceReferenceItem
 */
class DeviceReferenceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $usage = $this->usage_count ?? $this->usageCount();

        $data = [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'kind_label' => $this->kind->label(),
            'name' => $this->name,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'status_label' => $this->is_active ? 'Aktif' : 'Nonaktif',
            'deactivated_at' => $this->deactivated_at?->toIso8601String(),
            'usage_count' => $usage,
            'can_delete' => $usage === 0,
        ];

        // Hanya include code_prefix untuk jenis perangkat
        if ($this->kind->value === 'device_type') {
            $data['code_prefix'] = $this->code_prefix;
        }

        return $data;
    }
}
