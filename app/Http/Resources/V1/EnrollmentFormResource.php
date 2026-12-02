<?php

namespace App\Http\Resources\V1;

use App\Models\EnrollmentForm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EnrollmentForm
 */
class EnrollmentFormResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'academic_year' => $this->academic_year,
            'received_at' => $this->received_at->toDateString(),
            'is_correction' => $this->isCorrection(),
            'supersedes_id' => $this->supersedes_id,
            'reference' => $this->reference,
            'note' => $this->note,
            'original_name' => $this->original_name,
            'has_file' => filled($this->file_path),
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'classes' => SchoolClassResource::collection($this->whenLoaded('classes')),
        ];
    }
}
