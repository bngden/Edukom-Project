<?php

namespace Database\Seeders;

use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Domain\Scheduling\ScheduleBoard;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\Role;
use App\Models\DeviceReferenceItem;
use App\Models\DistributionAssignment;
use App\Models\Meeting;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Data contoh untuk uji lapangan Kurir (TKR6): satu tugas pengantaran dan satu penjemputan untuk akun Kurir demo.
 * Hanya APP_ENV=local; idempoten (dilewati bila Kurir demo sudah punya tugas). Akun dibuat bila DEMO_KURIR_PASSWORD diisi.
 *
 * Pemakaian: php artisan db:seed --class=KurirDemoSeeder
 */
class KurirDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('KurirDemoSeeder dilewati: hanya berjalan di APP_ENV=local.');

            return;
        }

        $courier = User::query()->where('email', 'krr001@edukom.test')->first();
        if (! $courier) {
            $password = (string) env('DEMO_KURIR_PASSWORD', '');
            if (mb_strlen($password) < 8) {
                $this->command?->warn('Akun krr001@edukom.test belum ada dan DEMO_KURIR_PASSWORD kosong; dilewati.');

                return;
            }
            $courier = User::query()->create(['email' => 'krr001@edukom.test', 'name' => 'Kurir Demo', 'role' => Role::Kurir, 'password' => $password, 'is_active' => true]);
        }
        if (DistributionAssignment::query()->where('courier_id', $courier->id)->exists()) {
            $this->command?->info('Kurir demo sudah punya tugas; dilewati.');

            return;
        }

        $admin = User::query()->where('role', Role::Admin)->first();
        $meeting = Meeting::query()->whereHas('school')->orderBy('date')->first();
        if (! $admin || ! $meeting) {
            $this->command?->warn('Admin atau Pertemuan belum ada; dilewati.');

            return;
        }
        $school = School::query()->findOrFail($meeting->school_id);
        if ($school->latitude === null || $school->longitude === null) {
            $school->forceFill(['latitude' => -7.7500000, 'longitude' => 110.3600000, 'geofence_radius_m' => $school->geofence_radius_m ?: 150])->save();
        }

        $type = DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::DeviceType)->where('is_active', true)->first()
            ?? DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
        $make = fn (string $tag) => Devices::create(['device_type_id' => $type->id, 'brand' => 'Acer', 'model_name' => 'Demo Kurir', 'serial_number' => 'DEMO-KR-'.$tag.'-'.uniqid(),
            'acquired_on' => '2026-01-01', 'condition' => 'good']);

        Auth::setUser($admin);
        $need = max([3, ...array_values(ScheduleBoard::meetingNeeds(collect([$meeting])))]);
        $delivery = collect(range(1, $need))->map(fn ($i) => $make("D{$i}"));
        DistributionAssignments::create(['kind' => 'delivery', 'school_id' => $school->id, 'courier_id' => $courier->id, 'scheduled_at' => now()->addDay()->setTime(8, 0)->toDateTimeString(),
            'meeting_ids' => [$meeting->id], 'device_ids' => $delivery->pluck('id')->all(), 'note' => 'Data contoh uji lapangan Kurir']);

        $pickup = collect(range(1, 3))->map(fn ($i) => $make("P{$i}"));
        $pickup->each(fn ($d) => $d->forceFill(['status' => DeviceStatus::Distributed, 'school_id' => $school->id])->save());
        DistributionAssignments::create(['kind' => 'pickup', 'school_id' => $school->id, 'courier_id' => $courier->id, 'scheduled_at' => now()->addDays(2)->setTime(13, 0)->toDateTimeString(),
            'meeting_ids' => [$meeting->id], 'device_ids' => $pickup->pluck('id')->all(), 'note' => 'Data contoh uji lapangan Kurir']);

        $this->command?->info('Dua tugas contoh dibuat untuk krr001 (kode aset: '.$delivery->pluck('asset_code')->merge($pickup->pluck('asset_code'))->implode(', ').').');
    }
}
