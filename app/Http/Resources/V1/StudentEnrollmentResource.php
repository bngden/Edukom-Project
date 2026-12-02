<?php

namespace App\Http\Resources\V1;

use App\Models\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StudentEnrollment
 */
class StudentEnrollmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'name' => $this->whenLoaded('student', fn () => $this->student->name),
            'nis' => $this->nis,
            'nisn' => $this->whenLoaded('student', fn () => $this->student->nisn),
            'school_id' => $this->school_id,
            'academic_year' => $this->academic_year,
            'school_class_id' => $this->school_class_id,
            'class_name' => $this->whenLoaded('schoolClass', fn () => $this->schoolClass->name),
            'started_on' => $this->started_on->toDateString(),
            'withdrawn_on' => $this->withdrawn_on?->toDateString(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'can_join_group' => $this->status->canJoinGroup(),
            'confirmation_source' => $this->confirmation_source,
        ];
    }
}
