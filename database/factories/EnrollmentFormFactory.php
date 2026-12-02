<?php

namespace Database\Factories;

use App\Models\EnrollmentForm;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnrollmentForm>
 */
class EnrollmentFormFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'academic_year' => '2026/2027',
            'received_at' => '2026-07-01',
            'reference' => 'Surat sekolah no. '.fake()->numerify('###/VII/2026'),
        ];
    }
}
