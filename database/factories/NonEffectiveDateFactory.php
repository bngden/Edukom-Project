<?php

namespace Database\Factories;

use App\Enums\NonEffectiveScope;
use App\Models\NonEffectiveDate;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NonEffectiveDate>
 */
class NonEffectiveDateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'starts_on' => '2026-11-09',
            'ends_on' => '2026-11-13',
            'description' => 'Ujian Tengah Semester',
            'source' => 'Surat Edaran Sekolah',
            'scope' => NonEffectiveScope::WholeSchool,
        ];
    }
}
