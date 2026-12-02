<?php

namespace Database\Factories;

use App\Models\Tutor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tutor>
 */
class TutorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'TNT-'.fake()->unique()->numerify('###'),
            'name' => fake()->name(),
            'phone' => fake()->numerify('08##-####-####'),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->streetAddress().', Kab. Sleman',
            'latitude' => fake()->randomFloat(7, -8.0, -7.5),
            'longitude' => fake()->randomFloat(7, 110.1, 110.5),
        ];
    }

    /**
     * Tanpa koordinat domisili, untuk menguji "Jarak Belum Tersedia" (KU-01.3).
     */
    public function withoutLocation(): static
    {
        return $this->state(['latitude' => null, 'longitude' => null]);
    }

    public function withBankAccount(): static
    {
        return $this->state([
            'bank_name' => 'BRI',
            'bank_account_number' => fake()->numerify('##########'),
            'bank_account_holder' => fake()->name(),
        ]);
    }
}
