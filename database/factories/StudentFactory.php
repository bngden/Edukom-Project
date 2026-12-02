<?php

namespace Database\Factories;

use App\Domain\Matching\NameNormalizer;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->name();

        return [
            'name' => $name,
            'normalized_name' => NameNormalizer::normalize($name),
            'nis' => fake()->unique()->numerify('####'),
            'nisn' => fake()->unique()->numerify('00########'),
        ];
    }

    public function named(string $name): static
    {
        return $this->state(['name' => $name, 'normalized_name' => NameNormalizer::normalize($name)]);
    }

    /**
     * Tanpa NIS dan NISN, untuk menguji aturan kemiripan nama (AC-ADM-02.6e).
     */
    public function withoutNumbers(): static
    {
        return $this->state(['nis' => null, 'nisn' => null]);
    }
}
