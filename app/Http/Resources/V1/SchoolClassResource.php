<?php

namespace App\Http\Resources\V1;

use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SchoolClass
 */
class SchoolClassResource extends JsonResource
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
            'name' => $this->name,
            'grade' => $this->grade,
            'grade_label' => 'Kelas '.$this->grade,
            'student_count' => $this->whenCounted('enrollments'),
        ];
    }
}
