<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $grade = fake()->numberBetween(1, 6);

        return [
            'school_id' => School::factory(),
            'academic_year' => '2026/2027',
            'name' => $grade.fake()->unique()->randomElement(['A', 'B', 'C', 'D', 'E', 'F']),
            'grade' => $grade,
        ];
    }
}
