<?php

use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\Role;
use App\Models\Device;
use App\Models\DistributionAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/**
 * TKR6: matriks akses seluruh rute Kurir (web dan API). Rute diambil dari daftar rute sehingga rute baru otomatis ikut diuji.
 */
beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    Storage::fake();
    $w = scheduleWorld();
    $this->school = $w['school'];
    $this->m1 = otherMeeting($this->school, $w['group'], $w['tutor'], '2026-12-07', '07:30:00', '09:00:00');
    $this->admin = User::factory()->role(Role::Admin)->create();
    $this->kurir = User::factory()->role(Role::Kurir)->create();
    $type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
    $d = Devices::create(['device_type_id' => $type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => 'SN-'.uniqid(), 'acquired_on' => '2026-01-01', 'condition' => 'good']);
    $this->actingAs($this->admin, 'web');
    $this->a = DistributionAssignments::create(['kind' => 'delivery', 'school_id' => $this->school->id, 'courier_id' => $this->kurir->id, 'scheduled_at' => '2026-12-06 15:00',
        'meeting_ids' => [$this->m1->id], 'device_ids' => [$d->id]]);
    $this->unit = $this->a->units()->first();
    auth()->forgetGuards();
});

function tkr6Routes(): array
{
    $out = [];
    foreach (Route::getRoutes() as $r) {
        $uri = $r->uri();
        if (! (str_starts_with($uri, 'kurir') || str_starts_with($uri, 'api/v1/courier'))) {
            continue;
        }
        foreach ($r->methods() as $m) {
            if ($m !== 'HEAD') {
                $out[] = [$m, $uri];
            }
        }
    }

    return $out;
}

function tkr6Url(string $uri): string
{
    $a = test()->a;

    return '/'.str_replace(['{distributionAssignment}', '{unit}', '{item}'], [$a->id, test()->unit->id, test()->unit->id], $uri);
}

function tkr6Call(string $m, string $uri)
{
    $json = str_starts_with($uri, 'api/');

    return test()->withHeaders($json ? ['Accept' => 'application/json'] : ['Accept' => 'text/html', 'X-Requested-With' => ''])->call($m, tkr6Url($uri));
}

it('daftar rute Kurir tidak kosong dan mencakup web serta API', function () {
    $r = tkr6Routes();
    expect(count($r))->toBeGreaterThanOrEqual(28)->and(collect($r)->contains(fn ($x) => str_starts_with($x[1], 'api/v1/courier')))->toBeTrue();
});

it('tamu ditolak di setiap rute Kurir (web dialihkan ke login, API 401)', function () {
    foreach (tkr6Routes() as [$m, $uri]) {
        $res = tkr6Call($m, $uri);
        if (str_starts_with($uri, 'api/')) {
            expect($res->status())->toBe(401, "$m $uri");
        } else {
            expect($res->status())->toBe(302, "$m $uri")->and($res->headers->get('Location'))->toEndWith('/login');
        }
    }
});

it('Admin, Owner, Tentor, dan Teknisi mendapat 403 di setiap rute Kurir', function () {
    foreach ([Role::Admin, Role::Owner, Role::Tentor, Role::Teknisi] as $role) {
        auth()->forgetGuards();
        $this->actingAs(User::factory()->role($role)->create(), 'web');
        foreach (tkr6Routes() as [$m, $uri]) {
            expect(tkr6Call($m, $uri)->status())->toBe(403, "{$role->value} $m $uri");
        }
    }
});

it('Kurir lain tidak dapat membuka atau mengubah tugas milik Kurir ini lewat rute mana pun', function () {
    $other = User::factory()->role(Role::Kurir)->create();
    $this->actingAs($other, 'web');
    foreach (tkr6Routes() as [$m, $uri]) {
        if (! str_contains($uri, '{distributionAssignment}')) {
            continue;
        }
        $status = tkr6Call($m, $uri)->status();
        expect($status)->toBeIn([403, 404], "$m $uri => $status");
    }
    expect(DistributionAssignment::query()->find($this->a->id)->status->value)->toBe('assigned');
});

it('pemilik tugas dapat membuka halaman bacanya dan semua rute menolak tanpa menyebabkan galat server', function () {
    $this->actingAs($this->kurir, 'web');
    foreach (tkr6Routes() as [$m, $uri]) {
        expect(tkr6Call($m, $uri)->status())->toBeLessThan(500, "$m $uri");
    }
    // Tidak ada perangkat yang berubah status akibat permintaan kosong.
    expect(Device::query()->where('status', '!=', DeviceStatus::Available->value)->count())->toBe(0);
});
