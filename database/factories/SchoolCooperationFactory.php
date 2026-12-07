<?php

namespace Database\Factories;

use App\Enums\DeviceSource;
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
            'start_date' => '2026-07-13',
            'end_date' => '2026-12-18',
            'device_source' => DeviceSource::EdukomLaptop,
            'document_number' => null,
            'note' => null,
        ];
    }

    public function schoolComputer(): static
    {
        return $this->state(['device_source' => DeviceSource::SchoolComputer]);
    }

    /**
     * Masa kerja sama yang sudah lewat (status Berakhir).
     */
    public function ended(): static
    {
        return $this->state(['academic_year' => '2025/2026', 'start_date' => '2026-01-05', 'end_date' => '2026-06-20']);
    }

    /**
     * Masa kerja sama yang belum mulai (status Direncanakan).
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
     * Masa kerja sama yang sedang berjalan hari ini (status Aktif).
     */
    public function active(): static
    {
        return $this->state(fn () => [
            'start_date' => today()->subMonth()->toDateString(),
            'end_date' => today()->addMonths(4)->toDateString(),
        ]);
    }
}
