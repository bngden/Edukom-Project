<?php

use App\Domain\Grouping\SessionPlanSources;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\Device;
use App\Models\School;
use App\Models\SchoolHour;
use App\Models\Tutor;
use App\Models\TutorAvailability;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = actingAsRole(Role::Admin);
    $this->school = School::factory()->create();
});

function availabilityFor(Tutor $t, int $weekday, int $adminId): void
{
    TutorAvailability::query()->create([
        'tutor_id' => $t->id, 'weekday' => $weekday, 'starts_at' => '08:00:00', 'ends_at' => '12:00:00',
        'valid_from' => today()->subMonth()->toDateString(), 'valid_until' => today()->addMonths(3)->toDateString(),
        'confirmed_at' => now(), 'created_by' => $adminId,
    ]);
}

it('tentor tersedia per hari dihitung dari ketersediaan tentor aktif', function () {
    [$a, $b] = [Tutor::factory()->create(), Tutor::factory()->create()];
    availabilityFor($a, 1, $this->admin->id);
    availabilityFor($b, 1, $this->admin->id);
    availabilityFor($a, 2, $this->admin->id);

    // Tanpa jam sekolah: angka terbesar Senin–Sabtu.
    expect(SessionPlanSources::tutorsPerDay($this->school, '2026/2027', Semester::Odd))->toBe(2);

    // Dengan jam sekolah Senin dan Selasa: angka terkecil di hari sekolah.
    foreach ([1, 2] as $d) {
        SchoolHour::query()->create(['school_id' => $this->school->id, 'academic_year' => '2026/2027', 'semester' => 'odd', 'weekday' => $d, 'starts_at' => '07:00:00', 'ends_at' => '12:00:00']);
    }
    expect(SessionPlanSources::tutorsPerDay($this->school, '2026/2027', Semester::Odd))->toBe(1);
});

it('laptop layak pakai dihitung dari inventaris, tanpa perangkat rusak atau jenis lain', function () {
    $laptop = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
    $proyektor = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Proyektor');
    $make = fn (string $sn, $type, array $o = []) => Devices::create(['device_type_id' => $type->id, 'brand' => 'Acer', 'model_name' => 'X', 'serial_number' => $sn, 'acquired_on' => '2026-01-15', 'condition' => 'good', 'school_id' => null, ...$o]);

    $make('L1', $laptop);
    $make('L2', $laptop, ['condition' => 'fair']);
    $make('L3', $laptop, ['condition' => 'poor']);
    $make('P1', $proyektor);
    $broken = $make('L4', $laptop);
    Device::query()->whereKey($broken->id)->update(['status' => 'damaged']);

    expect(SessionPlanSources::laptopsAvailable())->toBe(2);
});

it('halaman Kelompok menampilkan isian tentor dan laptop read-only serta tidak membocorkan kode Blade', function () {
    $this->get("/admin/kelompok?sekolah={$this->school->id}&tahun=2026/2027")
        ->assertOk()
        ->assertSee('name="tutors_per_day" readonly', false)
        ->assertSee('name="laptops_available" readonly', false)
        ->assertDontSee('@if', false)
        ->assertDontSee('@endif', false);
});
