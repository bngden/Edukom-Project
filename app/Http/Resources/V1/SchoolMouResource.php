<?php

namespace App\Http\Resources\V1;

use App\Models\SchoolCooperationMou;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Versi berkas MoU. Path disk tidak dibuka ke klien; berkas diunduh lewat endpoint tersendiri.
 *
 * @mixin SchoolCooperationMou
 */
class SchoolMouResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'version' => $this->version,
            'original_name' => $this->original_name,
            'note' => $this->note,
            'uploaded_at' => $this->created_at?->toIso8601String(),
            'uploaded_by' => $this->whenLoaded('uploader', fn () => $this->uploader?->name),
        ];
    }
}
