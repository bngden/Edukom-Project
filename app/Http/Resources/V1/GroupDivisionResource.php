<?php

namespace App\Http\Resources\V1;

use App\Models\GroupDivision;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GroupDivision
 */
class GroupDivisionResource extends JsonResource
{
    /** @var array<string, mixed>|null hasil GroupDivisions::check (AC-ADM-04.4) */
    public ?array $check = null;

    /**
     * @param  array<string, mixed>  $check
     */
    public function withCheck(array $check): static
    {
        $this->check = $check;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'academic_year' => $this->academic_year,
            'grade' => $this->grade,
            'classes' => SchoolClassResource::collection($this->whenLoaded('classes')),
            'laptops_per_group' => $this->laptops_per_group,
            'students_per_laptop' => $this->students_per_laptop,
            'max_members' => $this->max_members,
            'capacity' => $this->capacity(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'finalized_on' => $this->finalized_on?->toDateString(),
            'groups' => $this->whenLoaded('groups', fn () => $this->groups->map(fn ($g) => ['id' => $g->id, 'name' => $g->name])->all()),
            'check' => $this->when($this->check !== null, fn () => $this->check),
        ];
    }
}
