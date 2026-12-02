<?php

namespace App\Http\Resources\V1;

use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Program
 */
class ProgramResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $usage = $this->usage_count ?? $this->usageCount();

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'min_grade' => $this->min_grade,
            'max_grade' => $this->max_grade,
            'grade_label' => $this->gradeLabel(),
            'planned_meetings' => $this->planned_meetings,
            'is_active' => $this->is_active,
            'status_label' => $this->is_active ? 'Aktif' : 'Nonaktif',
            'usage_count' => $usage,
            'can_delete' => $usage === 0,
        ];
    }
}
