<?php

namespace Database\Factories;

use App\Enums\Semester;
use App\Models\ScheduleAgreement;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleAgreement>
 */
class ScheduleAgreementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'academic_year' => '2026/2027',
            'semester' => Semester::Odd,
            'agreed_on' => '2026-07-15',
            'school_representative' => fake()->name(),
            'edukom_representative' => fake()->name(),
        ];
    }
}
