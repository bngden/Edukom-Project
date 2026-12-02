<?php

namespace Database\Factories;

use App\Enums\GroupDivisionStatus;
use App\Models\GroupDivision;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupDivision>
 */
class GroupDivisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'academic_year' => '2026/2027',
            'grade' => 4,
            'laptops_per_group' => 8,
            'students_per_laptop' => 2,
            'max_members' => 15,
            'status' => GroupDivisionStatus::Draft,
        ];
    }
}
