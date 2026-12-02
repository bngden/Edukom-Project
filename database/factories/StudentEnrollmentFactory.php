<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentEnrollment>
 */
class StudentEnrollmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'school_id' => School::factory(),
            'academic_year' => '2026/2027',
            'school_class_id' => SchoolClass::factory(),
            'nis' => fake()->numerify('####'),
            'started_on' => '2026-07-13',
            'status' => EnrollmentStatus::Validated,
        ];
    }

    public function withdrawn(string $on = '2026-10-01'): static
    {
        return $this->state(['status' => EnrollmentStatus::Withdrawn, 'withdrawn_on' => $on]);
    }
}
