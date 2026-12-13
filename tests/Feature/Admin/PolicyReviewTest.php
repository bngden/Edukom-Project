<?php

use App\Domain\Versioning\VersionTimeline;
use App\Enums\Role;
use App\Models\HonorComponent;
use App\Models\PolicyParameter;
use App\Models\PolicyParameterVersion;
use Database\Seeders\HonorComponentSeeder;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['late_tolerance_minutes']);
    (new HonorComponentSeeder)->run();
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
});

it('Admin melihat komponen honorarium dan parameter beserta nilai berlaku dan riwayat via API', function () {
    actingAsRole(Role::Admin);
    $p = $this->getJson('/api/v1/policy-parameters')->assertOk()->json('data');
    expect(collect($p)->pluck('key'))->toContain('late_tolerance_minutes');
    $this->getJson('/api/v1/policy-parameters/late_tolerance_minutes')->assertOk()->assertJsonPath('data.key', 'late_tolerance_minutes')->assertJsonStructure(['data' => ['versions', 'current_effective_from']]);
    $c = $this->getJson('/api/v1/honor-components')->assertOk()->json('data');
    expect($c)->not->toBeEmpty();
    $this->getJson("/api/v1/honor-components/{$c[0]['id']}")->assertOk();
    $this->getJson("/api/v1/honor-components/{$c[0]['id']}/tier-sets")->assertOk();
});

it('Admin tidak dapat menambah, mengubah, atau menonaktifkan komponen maupun parameter', function () {
    actingAsRole(Role::Admin);
    $h = HonorComponent::query()->firstOrFail();
    $before = [PolicyParameterVersion::query()->count(), HonorComponent::query()->count()];
    $this->postJson('/api/v1/honor-components', ['name' => 'Baru'])->assertForbidden();
    $this->patchJson("/api/v1/honor-components/{$h->id}", ['name' => 'Ubah'])->assertForbidden();
    $this->postJson("/api/v1/honor-components/{$h->id}/rates", ['amount' => 1, 'effective_from' => '2027-01-01', 'reason' => 'x'])->assertForbidden();
    $this->postJson("/api/v1/honor-components/{$h->id}/deactivate", ['effective_from' => '2027-01-01', 'reason' => 'x'])->assertForbidden();
    $this->postJson('/api/v1/policy-parameters/late_tolerance_minutes/versions', ['value' => 5, 'effective_from' => '2027-01-01', 'reason' => 'x'])->assertForbidden();
    expect([PolicyParameterVersion::query()->count(), HonorComponent::query()->count()])->toBe($before);
});

it('akses baca dan tulis menurut peran', function (Role $role, int $read) {
    actingAsRole($role);
    $this->getJson('/api/v1/policy-parameters')->assertStatus($read);
    $this->getJson('/api/v1/honor-components')->assertStatus($read);
    $this->withHeaders($this->html)->get('/admin/pengaturan/parameter')->assertStatus($read === 200 && $role === Role::Admin ? 200 : 403);
    $this->withHeaders($this->html)->get('/admin/pengaturan/komponen-honor')->assertStatus($role === Role::Admin ? 200 : 403);
})->with([[Role::Admin, 200], [Role::Owner, 200], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('halaman Admin menampilkan nilai berlaku, tanggal mulai, perubahan terjadwal, dan riwayat tanpa kontrol ubah', function () {
    $owner = actingAsRole(Role::Owner);
    $param = PolicyParameter::query()->where('key', 'late_tolerance_minutes')->firstOrFail();
    VersionTimeline::add(new PolicyParameterVersion(['policy_parameter_id' => $param->id, 'value' => 20, 'effective_from' => '2027-01-15']), 'Penyesuaian kebijakan');
    actingAsRole(Role::Admin);
    $r = $this->withHeaders($this->html)->get('/admin/pengaturan/parameter')->assertOk()->assertSee($param->label)->assertSee('berlaku sejak')->assertSee('Berubah')->assertSee('hanya dapat diubah oleh Owner');
    expect($r->getContent())->not->toContain('Tetapkan nilai');
    $d = $this->withHeaders($this->html)->get("/admin/pengaturan/parameter/{$param->key}")->assertOk()->assertSee('Riwayat perubahan')->assertSee('Penyesuaian kebijakan');
    expect($d->getContent())->not->toContain('name="effective_from"');
    $h = HonorComponent::query()->firstOrFail();
    $this->withHeaders($this->html)->get('/admin/pengaturan/komponen-honor')->assertOk()->assertSee($h->name)->assertSee('Riwayat');
    $s = $this->withHeaders($this->html)->get("/admin/pengaturan/komponen-honor/{$h->id}")->assertOk()->assertSee($h->name)->assertSee('Riwayat perubahan');
    expect($s->getContent())->not->toContain('name="effective_from"');
    $this->withHeaders($this->html)->get('/admin/pengaturan')->assertOk()->assertSee('Parameter kebijakan');
    expect($owner->role)->toBe(Role::Owner);
});
