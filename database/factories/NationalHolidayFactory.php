<?php

namespace Database\Factories;

use App\Models\NationalHoliday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NationalHoliday>
 */
class NationalHolidayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('2026-01-01', '2026-12-31')->format('Y-m-d'),
            'name' => fake()->randomElement(['Tahun Baru', 'Hari Kemerdekaan', 'Hari Buruh', 'Hari Pancasila']),
        ];
    }
}
