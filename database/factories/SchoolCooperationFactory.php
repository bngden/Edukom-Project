<?php

namespace Database\Factories;

use App\Enums\SemesterScope;
use App\Models\School;
use App\Models\SchoolCooperation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolCooperation>
 */
class SchoolCooperationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'academic_year' => '2026/2027',
            'semester_scope' => SemesterScope::Odd,
            'start_date' => '2026-07-13',
            'end_date' => '2026-12-18',
            'pic_name' => fake()->name(),
            'pic_phone' => fake()->numerify('08##-####-####'),
        ];
    }

    /**
     * Periode yang sudah lewat (status Berakhir).
     */
    public function ended(): static
    {
        return $this->state(['academic_year' => '2025/2026', 'semester_scope' => SemesterScope::Even, 'start_date' => '2026-01-05', 'end_date' => '2026-06-20']);
    }

    /**
     * Periode yang belum mulai (status Direncanakan).
     */
    public function planned(): static
    {
        return $this->state(fn () => [
            'academic_year' => '2027/2028',
            'start_date' => today()->addMonths(2)->toDateString(),
            'end_date' => today()->addMonths(7)->toDateString(),
        ]);
    }

    /**
     * Periode yang sedang berjalan hari ini (status Aktif).
     */
    public function active(): static
    {
        return $this->state(fn () => [
            'start_date' => today()->subMonth()->toDateString(),
            'end_date' => today()->addMonths(4)->toDateString(),
        ]);
    }

    public function cancelled(string $reason = 'Sekolah membatalkan kerja sama.'): static
    {
        return $this->state(fn () => ['cancelled_at' => now(), 'cancel_reason' => $reason]);
    }
}
