<?php

namespace App\Http\Resources\V1;

use App\Domain\Program\ProgramAssignments;
use App\Models\ProgramAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProgramAssignment
 */
class ProgramAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $on = $request->date('on') ?? today();
        $status = $this->status($on);
        $classes = $this->classesOn($on);

        return [
            'id' => $this->id,
            'program_id' => $this->program_id,
            'program' => $this->whenLoaded('program', fn () => [
                'code' => $this->program->code,
                'name' => $this->program->name,
                'grade_label' => $this->program->gradeLabel(),
                'planned_meetings' => $this->program->planned_meetings,
            ]),
            'school_id' => $this->school_id,
            'academic_year' => $this->academic_year,
            'semester' => $this->semester->value,
            'semester_label' => $this->semester->label(),
            'period_label' => $this->periodLabel(),
            'coordination_note' => $this->coordination_note,
            'status' => $status->value,
            'status_label' => $status->label(),
            'can_be_scheduled' => $status->canBeScheduled(),
            'classes' => $classes->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'grade' => $c->grade])->all(),
            // Peserta dihitung dari keanggotaan kelas, satu siswa satu kali (AC-ADM-03.4).
            'participant_count' => ProgramAssignments::participantCountOn($this->resource, $on),
        ];
    }
}
