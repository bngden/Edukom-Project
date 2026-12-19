<?php

namespace Database\Seeders;

use App\Domain\Inventory\DeviceIssues;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Domain\Repair\RepairTickets;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\Role;
use App\Models\DeviceIssueReport;
use App\Models\DeviceReferenceItem;
use App\Models\RepairTicket;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Data contoh untuk uji lapangan Teknisi (TTK4): lima tiket perbaikan dengan status berbeda untuk akun Teknisi demo.
 * Hanya APP_ENV=local (atau testing); idempoten (dilewati bila laporan bertanda "Data contoh uji lapangan Teknisi" sudah ada).
 * Akun tkn001@edukom.test dibuat bila DEMO_TEKNISI_PASSWORD diisi (minimal 8 karakter).
 *
 * Pemakaian: php artisan db:seed --class=TeknisiDemoSeeder
 */
class TeknisiDemoSeeder extends Seeder
{
    private const TAG = 'Data contoh uji lapangan Teknisi';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('TeknisiDemoSeeder dilewati: hanya berjalan di APP_ENV=local.');

            return;
        }

        $tech = User::query()->where('email', 'tkn001@edukom.test')->first();
        if (! $tech) {
            $password = (string) env('DEMO_TEKNISI_PASSWORD', '');
            if (mb_strlen($password) < 8) {
                $this->command?->warn('Akun tkn001@edukom.test belum ada dan DEMO_TEKNISI_PASSWORD kosong; dilewati.');

                return;
            }
            $tech = User::query()->create(['email' => 'tkn001@edukom.test', 'name' => 'Teknisi Demo', 'role' => Role::Teknisi, 'password' => $password, 'is_active' => true]);
        }
        $admin = User::query()->where('role', Role::Admin)->first();
        if (! $admin) {
            $this->command?->warn('Admin belum ada; dilewati.');

            return;
        }
        if (DeviceIssueReport::query()->where('description', 'like', self::TAG.'%')->exists()) {
            $this->command?->info('Tiket Teknisi demo sudah ada; dilewati.');

            return;
        }

        $type = DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::DeviceType)->where('is_active', true)->first()
            ?? DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
        $category = DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::IssueCategory)->where('is_active', true)->where('is_damage', true)->first()
            ?? tap(DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Layar rusak'), fn ($c) => $c->forceFill(['is_damage' => true])->save());
        $school = School::query()->first();

        $make = function (string $tag, string $symptom, bool $atSchool = false) use ($type, $category, $admin, $school): RepairTicket {
            Auth::setUser($admin);
            $device = Devices::create(['device_type_id' => $type->id, 'brand' => 'Acer', 'model_name' => 'Demo Teknisi', 'serial_number' => 'DEMO-TK-'.$tag.'-'.uniqid(),
                'acquired_on' => '2026-01-01', 'condition' => 'good']);
            if ($atSchool && $school) {
                $device->forceFill(['status' => DeviceStatus::Distributed, 'school_id' => $school->id])->save();
            }
            $report = DeviceIssues::report(['device_id' => $device->id, 'category_id' => $category->id, 'description' => self::TAG.': '.$symptom], null, $admin);
            DeviceIssues::confirmDamage($report);

            return RepairTicket::query()->where('device_id', $device->id)->firstOrFail();
        };

        $make('A', 'perangkat masih di sekolah, menunggu dijemput Kurir', atSchool: true);
        $make('B', 'tiket baru, siap dikerjakan');

        $working = $make('C', 'layar bergaris');
        Auth::setUser($tech);
        RepairTickets::start($working, now()->subDays(2)->toDateString());
        RepairTickets::addAction($working, now()->subDay()->toDateString(), 'Diagnosa kabel fleksibel layar');
        RepairTickets::addPart($working, 'Kabel fleksibel layar 14"', 1);

        $ready = $make('D', 'baterai kembung');
        Auth::setUser($tech);
        RepairTickets::start($ready, now()->subDays(3)->toDateString());
        RepairTickets::addAction($ready, now()->toDateString(), 'Ganti baterai');
        RepairTickets::addPart($ready, 'Baterai 4 sel', 1, 'Original');
        RepairTickets::update($ready, ['finished_at' => now()->toDateString(), 'cost' => 450000]);

        $proposed = $make('E', 'papan induk korslet');
        Auth::setUser($tech);
        RepairTickets::start($proposed, now()->subDays(4)->toDateString());
        RepairTickets::addAction($proposed, now()->subDays(2)->toDateString(), 'Uji papan induk, tidak menyala');
        RepairTickets::requestUnrepairable($proposed, 'Papan induk korslet, biaya melebihi nilai perangkat.');

        Auth::logout();
        $this->command?->info('Lima tiket contoh dibuat untuk tkn001: menunggu dijemput, terbuka, dikerjakan, siap diselesaikan, diajukan tidak dapat diperbaiki.');
    }
}
