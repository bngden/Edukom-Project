<?php

use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\DeviceReferenceItem;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
    $this->admin = actingAsRole(Role::Admin);
});

function deviceItem(string $name = 'Laptop', DeviceReferenceKind $kind = DeviceReferenceKind::DeviceType): DeviceReferenceItem
{
    return DeviceReferences::create($kind, $name);
}

it('Admin menambah butir dan nomor urut berjalan per jenis', function () {
    $a = $this->postJson('/api/v1/device-references/device-types', ['name' => 'Laptop'])->assertCreated()->json('data');
    $b = $this->postJson('/api/v1/device-references/device-types', ['name' => 'Charger'])->assertCreated()->json('data');
    $c = $this->postJson('/api/v1/device-references/issue-categories', ['name' => 'Layar rusak'])->assertCreated()->json('data');

    expect([$a['sort_order'], $b['sort_order'], $c['sort_order']])->toBe([1, 2, 1])
        ->and($a['kind'])->toBe('device_type')->and($a['status_label'])->toBe('Aktif')->and($a['can_delete'])->toBeTrue();
    expect(AuditLog::query()->where('action', 'device_reference.created')->count())->toBe(3);
});

it('nama divalidasi: wajib, 3–150 karakter, unik per jenis tanpa membedakan huruf', function () {
    deviceItem('Laptop');

    $this->postJson('/api/v1/device-references/device-types', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->postJson('/api/v1/device-references/device-types', ['name' => 'ab'])->assertUnprocessable();
    $this->postJson('/api/v1/device-references/device-types', ['name' => str_repeat('a', 151)])->assertUnprocessable();
    $this->postJson('/api/v1/device-references/device-types', ['name' => 'LAPTOP'])->assertUnprocessable()->assertJsonValidationErrors('name');
    // Nama yang sama pada jenis lain boleh.
    $this->postJson('/api/v1/device-references/issue-categories', ['name' => 'Laptop'])->assertCreated();
    $this->postJson('/api/v1/device-references/unknown', ['name' => 'Laptop'])->assertNotFound();
});

it('mengubah nama dan mencatat riwayat; nama sendiri tidak dianggap duplikat', function () {
    $item = deviceItem('Laptop');

    $this->patchJson("/api/v1/device-references/items/{$item->id}", ['name' => 'Laptop Edukom'])->assertOk()->assertJsonPath('data.name', 'Laptop Edukom');
    $this->patchJson("/api/v1/device-references/items/{$item->id}", ['name' => 'Laptop Edukom'])->assertOk();
    $this->patchJson("/api/v1/device-references/items/{$item->id}", ['name' => 'Laptop Edukom', 'is_active' => false])->assertUnprocessable();

    $log = AuditLog::query()->where('action', 'device_reference.renamed')->first();
    expect($log->before)->toBe(['name' => 'Laptop'])->and($log->after)->toBe(['name' => 'Laptop Edukom']);
});

it('butir nonaktif tidak muncul pada pilihan baru dan dapat diaktifkan kembali (AC-AD-34.2)', function () {
    $item = deviceItem('Proyektor');
    deviceItem('Laptop');

    $this->postJson("/api/v1/device-references/items/{$item->id}/deactivate")->assertNoContent();
    expect(DeviceReferences::options(DeviceReferenceKind::DeviceType)->pluck('name')->all())->toBe(['Laptop']);
    $this->postJson("/api/v1/device-references/items/{$item->id}/deactivate")->assertConflict();

    $this->getJson('/api/v1/device-references/device-types?status=inactive')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status_label', 'Nonaktif');

    $this->postJson("/api/v1/device-references/items/{$item->id}/activate")->assertNoContent();
    expect(DeviceReferences::options(DeviceReferenceKind::DeviceType))->toHaveCount(2);
    $this->postJson("/api/v1/device-references/items/{$item->id}/activate")->assertConflict();
});

it('butir yang belum dipakai dapat dihapus; yang sudah dipakai ditolak 409 (AC-AD-34.3)', function () {
    $free = deviceItem('Kabel');
    $used = deviceItem('Laptop');

    // Modul pemakai mendaftarkan tabelnya di config; di sini memakai tabel nyata sebagai pengganti.
    config(['edukom.reference_usage' => [DeviceReferenceItem::class => [['device_reference_items', 'id']]]]);
    expect($used->fresh()->isUsed())->toBeTrue();
    $this->deleteJson("/api/v1/device-references/items/{$used->id}")->assertConflict()->assertJsonPath('code', 'REFERENCE_IN_USE');
    $this->getJson('/api/v1/device-references/device-types')->assertJsonPath('data.0.can_delete', false);

    config(['edukom.reference_usage' => [DeviceReferenceItem::class => []]]);
    $this->deleteJson("/api/v1/device-references/items/{$free->id}")->assertNoContent();
    expect(DeviceReferenceItem::query()->find($free->id))->toBeNull()
        ->and(AuditLog::query()->where('action', 'device_reference.deleted')->count())->toBe(1);
});

it('urutan dapat digeser dan hanya berlaku dalam satu jenis', function () {
    $a = deviceItem('A satu');
    $b = deviceItem('B dua');
    deviceItem('Lain', DeviceReferenceKind::IssueCategory);

    DeviceReferences::move($b, -1);
    expect(DeviceReferences::listing(DeviceReferenceKind::DeviceType)->pluck('name')->all())->toBe(['B dua', 'A satu']);
    DeviceReferences::move($b, -1); // sudah teratas: tidak berubah
    expect($b->fresh()->sort_order)->toBe(1)->and($a->fresh()->sort_order)->toBe(2);
});

it('pencarian menyaring nama', function () {
    deviceItem('Laptop');
    deviceItem('Charger');

    $this->getJson('/api/v1/device-references/device-types?search=lap')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/device-references/device-types?status=bogus')->assertUnprocessable();
});

it('halaman Pengaturan menampilkan daftar, menambah, mengubah, menonaktifkan, dan menghapus', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => '']);
    $item = deviceItem('Laptop');

    $this->get('/admin/pengaturan')->assertOk()->assertSee('Laptop')->assertSee('Jenis perangkat')->assertSee('Kategori kendala perangkat');
    $this->post('/admin/pengaturan/rujukan/kategori-kendala', ['name' => 'Baterai kembung'])->assertRedirect();
    $this->get('/admin/pengaturan?daftar=kategori-kendala')->assertOk()->assertSee('Baterai kembung');
    $this->post('/admin/pengaturan/rujukan/jenis-perangkat', ['name' => ''])->assertSessionHasErrors('name', null, 'create');
    $this->patch("/admin/pengaturan/rujukan/butir/{$item->id}", ['name' => 'Laptop Edukom'])->assertRedirect();
    $this->post("/admin/pengaturan/rujukan/butir/{$item->id}/nonaktifkan")->assertRedirect();
    expect($item->fresh()->is_active)->toBeFalse();
    $this->post("/admin/pengaturan/rujukan/butir/{$item->id}/aktifkan")->assertRedirect();
    $this->post("/admin/pengaturan/rujukan/butir/{$item->id}/geser/naik")->assertRedirect();
    $this->delete("/admin/pengaturan/rujukan/butir/{$item->id}")->assertRedirect();
    expect(DeviceReferenceItem::query()->find($item->id))->toBeNull();
});

it('peran selain Admin ditolak dan tamu 401', function (Role $role) {
    $item = deviceItem('Laptop');
    actingAsRole($role);

    $this->getJson('/api/v1/device-references/device-types')->assertForbidden();
    $this->postJson('/api/v1/device-references/device-types', ['name' => 'Baru'])->assertForbidden();
    $this->patchJson("/api/v1/device-references/items/{$item->id}", ['name' => 'Ubah'])->assertForbidden();
    $this->postJson("/api/v1/device-references/items/{$item->id}/deactivate")->assertForbidden();
    $this->deleteJson("/api/v1/device-references/items/{$item->id}")->assertForbidden();
    $this->get('/admin/pengaturan')->assertForbidden();
    expect($item->fresh()->is_active)->toBeTrue();
})->with('all_roles_except_admin');

it('tamu ditolak 401', function () {
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/device-references/device-types')->assertUnauthorized();
});
