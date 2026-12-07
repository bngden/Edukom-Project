<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $regency = fake()->randomElement(['Kab. Sleman', 'Kota Yogyakarta', 'Kab. Bantul', 'Kab. Kulon Progo']);

        return [
            'name' => 'SD '.fake()->randomElement(['Negeri', 'Muhammadiyah', 'Kanisius', 'Tarakanita']).' '.fake()->unique()->city(),
            'npsn' => fake()->unique()->numerify('204#####'),
            'address' => fake()->streetAddress().', '.$regency,
            'regency' => $regency,
            'contact_phone' => fake()->numerify('08##-####-####'),
            'pic_name' => fake()->name(),
            'latitude' => fake()->randomFloat(7, -8.0, -7.5),
            'longitude' => fake()->randomFloat(7, 110.1, 110.5),
            'geofence_radius_m' => fake()->randomElement([100, 150, 200]),
            'requires_physical_sheet' => fake()->boolean(30),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false, 'deactivated_at' => now()]);
    }

    /**
     * Tanpa titik lokasi, untuk menguji sekolah yang batas areanya belum diukur.
     */
    public function withoutLocation(): static
    {
        return $this->state(['latitude' => null, 'longitude' => null, 'geofence_radius_m' => null]);
    }
}
