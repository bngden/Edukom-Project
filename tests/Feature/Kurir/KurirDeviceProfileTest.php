<?php

use App\Domain\Inventory\DeviceLabels;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\Role;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\School;

const TKR1_H = ['Accept' => 'text/html', 'X-Requested-With' => ''];

function tkr1Device(?int $schoolId = null): Device
{
    $type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');

    return Devices::create(['device_type_id' => $type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => 'SN-K1', 'acquired_on' => '2026-01-01', 'condition' => 'good', 'school_id' => $schoolId]);
}

it('AC-KR-05.1 isi QR adalah tautan profil dan profil menampilkan data aset', function () {
    $d = tkr1Device();
    expect(DeviceLabels::payload($d->asset_code))->toEndWith('/p/'.$d->asset_code);
    actingAsRole(Role::Kurir);
    $this->withHeaders(TKR1_H)->get('/p/'.$d->asset_code)->assertOk()->assertSee($d->asset_code)->assertSee('Acer')->assertSee('Riwayat transaksi')->assertSee('Aset terdaftar');
});

it('AC-KR-05.2 tautan penuh dan kode ketikan sama-sama menemukan perangkat lewat halaman pindai', function () {
    $d = tkr1Device();
    actingAsRole(Role::Kurir);
    $this->withHeaders(TKR1_H)->get('/kurir/pindai')->assertOk()->assertSee('Atau ketik kode aset');
    $this->withHeaders(TKR1_H)->post('/kurir/pindai', ['code' => url('/p/'.$d->asset_code)])->assertRedirect('/p/'.$d->asset_code);
    $this->withHeaders(TKR1_H)->post('/kurir/pindai', ['code' => strtolower($d->asset_code)])->assertRedirect('/p/'.$d->asset_code);
    $this->withHeaders(TKR1_H)->post('/kurir/pindai', ['code' => 'XXX-1'])->assertSessionHasErrors('code');
});

it('AC-KR-05.3 kode tidak dikenal menghasilkan 404', function () {
    actingAsRole(Role::Kurir);
    $this->withHeaders(TKR1_H)->get('/p/TIDAK-ADA')->assertNotFound();
});

it('AC-KR-05.4 riwayat memuat laporan kerusakan dan kendala terbuka', function () {
    $d = tkr1Device();
    $cat = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Layar rusak');
    $admin = actingAsRole(Role::Admin);
    $r = DeviceIssueReport::query()->create(['number' => 'LK-0001', 'device_id' => $d->id, 'category_id' => $cat->id, 'reporter_id' => $admin->id, 'reporter_role' => 'admin', 'description' => 'Layar retak parah', 'status' => 'submitted', 'previous_device_status' => 'available', 'reported_at' => now()]);
    $this->withHeaders(TKR1_H)->get('/p/'.$d->asset_code)->assertOk()->assertSee('Kerusakan dilaporkan: Layar rusak')->assertSee('Layar retak parah')->assertSee('Kendala yang masih terbuka');
});

it('AC-KR-05.5 Tentor hanya melihat perangkat di sekolahnya dan tanpa riwayat', function () {
    $d = tkr1Device(School::factory()->create()->id);
    actingAsRole(Role::Tentor);
    $this->withHeaders(TKR1_H)->get('/p/'.$d->asset_code)->assertNotFound();
});

it('matriks akses profil: Owner Admin Teknisi lihat, tamu diarahkan masuk', function () {
    $d = tkr1Device();
    foreach ([Role::Owner, Role::Admin, Role::Teknisi, Role::Kurir] as $role) {
        actingAsRole($role);
        $this->withHeaders(TKR1_H)->get('/p/'.$d->asset_code)->assertOk();
    }
    auth()->forgetGuards();
    $this->app['auth']->forgetGuards();
    $this->get('/p/'.$d->asset_code, TKR1_H)->assertRedirect();
});

it('halaman pindai hanya untuk Kurir', function () {
    foreach ([Role::Owner, Role::Admin, Role::Tentor, Role::Teknisi] as $role) {
        actingAsRole($role);
        $this->withHeaders(TKR1_H)->get('/kurir/pindai')->assertForbidden();
    }
});
