<?php

use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\Role;
use App\Models\AuditLog;

beforeEach(function () {
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop', 'LAP');
    $this->typeNoPrefix = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Tablet');

    // Buat perangkat lewat Devices::create(), lalu ubah kode jadi EDK lama
    $this->devices = collect();
    for ($i = 0; $i < 3; $i++) {
        $d = Devices::create(['device_type_id' => $this->type->id, 'brand' => 'Test', 'model_name' => 'Model', 'serial_number' => 'SN-00'.($i + 1)]);
        $d->forceFill(['asset_code' => 'EDK-00000'.($i + 1)])->save();
        $this->devices->push($d);
    }
});

it('migrasi kode EDK ke prefix baru dengan benar', function () {
    Artisan::call('edukom:ubah-kode-aset');

    $this->devices->each(function ($d) {
        $d->refresh();
        expect($d->asset_code)->toBe(sprintf('LAP-%06d', $d->id));
        expect(AuditLog::query()->where('action', 'device.asset_code_migrated')->where('subject_id', $d->id)->count())->toBe(1);
    });
});

it('--dry-run menampilkan perubahan tanpa ubah data', function () {
    Artisan::call('edukom:ubah-kode-aset', ['--dry-run' => true]);

    $this->devices->each(function ($d) {
        expect($d->fresh()->asset_code)->toStartWith('EDK-');
    });
    expect(AuditLog::query()->where('action', 'device.asset_code_migrated')->count())->toBe(0);
});

it('aman dijalankan dua kali (kode sudah baru, dilewati)', function () {
    Artisan::call('edukom:ubah-kode-aset');
    $first = $this->devices[0]->fresh()->asset_code;

    Artisan::call('edukom:ubah-kode-aset');
    $second = $this->devices[0]->fresh()->asset_code;

    expect($first)->toBe($second)->and(AuditLog::query()->where('action', 'device.asset_code_migrated')->count())->toBe(3);
});

it('jenis tanpa awalan dilewati dengan peringatan', function () {
    $d = Devices::create(['device_type_id' => $this->typeNoPrefix->id, 'brand' => 'Test', 'model_name' => 'Model', 'serial_number' => 'SN-999']);
    $d->forceFill(['asset_code' => 'EDK-000099'])->save();

    Artisan::call('edukom:ubah-kode-aset');
    expect($d->fresh()->asset_code)->toBe('EDK-000099'); // tetap EDK
});

it('juga migrasi perangkat berstatus Nonaktif', function () {
    $d = Devices::create(['device_type_id' => $this->type->id, 'brand' => 'Test', 'model_name' => 'Model', 'serial_number' => 'SN-998']);
    $d->forceFill(['asset_code' => 'EDK-000098', 'status' => 'inactive'])->save();

    Artisan::call('edukom:ubah-kode-aset');
    $d->refresh();
    expect($d->asset_code)->toMatch('/^LAP-\d{6}$/')
        ->and($d->asset_code)->toBe(sprintf('LAP-%06d', $d->id));
});

it('kode baru ditemukan saat dipindai Kurir', function () {
    Artisan::call('edukom:ubah-kode-aset');
    $device = $this->devices[0]->fresh();
    $newCode = $device->asset_code;

    actingAsRole(Role::Kurir);
    $this->getJson("/p/{$newCode}")->assertOk();
});
