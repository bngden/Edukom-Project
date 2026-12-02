<?php

namespace Database\Factories;

use App\Models\Program;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $min = fake()->numberBetween(1, 4);

        return [
            'code' => 'PRG-'.fake()->unique()->numerify('###'),
            'name' => fake()->randomElement(['Dasar Komputer', 'Pengolah Kata', 'Pengolah Angka', 'Pemrograman Dasar']),
            'min_grade' => $min,
            'max_grade' => fake()->numberBetween($min, 6),
            'planned_meetings' => fake()->randomElement([12, 14, 16]),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false, 'deactivated_at' => now()]);
    }

    public function grades(int $min, int $max): static
    {
        return $this->state(['min_grade' => $min, 'max_grade' => $max]);
    }
}
