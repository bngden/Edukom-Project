<?php

namespace Database\Factories;

use App\Enums\Semester;
use App\Models\Program;
use App\Models\ProgramAssignment;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramAssignment>
 */
class ProgramAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'program_id' => Program::factory(),
            'school_id' => School::factory(),
            'academic_year' => '2026/2027',
            'semester' => Semester::Odd,
            'coordination_note' => 'Disepakati dengan kepala sekolah.',
        ];
    }
}
