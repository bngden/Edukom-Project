<?php

use App\Enums\Role;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    config(['services.apiindonesia.key' => 'kunci-uji', 'services.apiindonesia.base' => 'https://use.apiindonesia.id']);
});

it('menolak tamu dan peran selain Admin', function () {
    $this->getJson('/admin/sekolah-ref/cari?q=kebangsaan')->assertUnauthorized();
    actingAsRole(Role::Tentor);
    $this->getJson('/admin/sekolah-ref/cari?q=kebangsaan')->assertForbidden();
});

it('mencari sekolah, mengirim x-api-key dari server, dan memakai cache untuk kata yang sama', function () {
    Http::fake(['use.apiindonesia.id/*' => Http::response(['success' => true, 'data' => [
        ['npsn' => '20401234', 'name' => 'SD Kebangsaan 1', 'jenis' => 'SD', 'status' => 'Negeri', 'address' => 'Jl. A', 'accreditation' => '', 'is_active' => 1],
        ['npsn' => '20409999', 'name' => 'SD Tutup', 'jenis' => 'SD', 'status' => 'Swasta', 'address' => null, 'accreditation' => 'A', 'is_active' => 0],
    ]])]);
    actingAsRole(Role::Admin);

    $this->getJson('/admin/sekolah-ref/cari?q=Kebangsaan')->assertOk()
        ->assertJsonCount(1, 'results')->assertJsonPath('results.0.npsn', '20401234')->assertJsonPath('results.0.accreditation', null);
    $this->getJson('/admin/sekolah-ref/cari?q=%20%20kebangsaan%20')->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn ($r) => $r->hasHeader('x-api-key', 'kunci-uji') && str_contains($r->url(), '/api/v1/sekolah/search'));
});

it('menolak kata kunci kurang dari 3 huruf tanpa memanggil API', function () {
    Http::fake();
    actingAsRole(Role::Admin);
    $this->getJson('/admin/sekolah-ref/cari?q=ab')->assertUnprocessable();
    Http::assertNothingSent();
});

it('mengambil detail menurut NPSN dan menormalkan kabupaten/kota', function () {
    Http::fake(['use.apiindonesia.id/*' => Http::response(['success' => true, 'data' => [
        'npsn' => '20401234', 'name' => 'SD Kebangsaan 1', 'address' => 'Jl. A', 'regency_name' => 'KAB. SLEMAN', 'jenis' => 'SD', 'status' => 'Negeri',
    ]])]);
    actingAsRole(Role::Admin);

    $this->getJson('/admin/sekolah-ref/20401234')->assertOk()
        ->assertJsonPath('result.npsn', '20401234')->assertJsonPath('result.regency', fn ($v) => is_string($v) && $v !== '');
});

it('mengembalikan 404 untuk NPSN yang tidak ada dan 404 untuk format salah tanpa memanggil API', function () {
    Http::fake(['use.apiindonesia.id/*' => Http::response(['success' => false], 404)]);
    actingAsRole(Role::Admin);
    $this->getJson('/admin/sekolah-ref/20401234')->assertNotFound();
    $this->getJson('/admin/sekolah-ref/abc')->assertNotFound();
    Http::assertSentCount(1);
});

it('memberi pesan ramah saat kuota habis, terlalu banyak permintaan, atau key belum diisi', function (int $status, string $fragment) {
    Http::fake(['use.apiindonesia.id/*' => Http::response(['error' => 'x'], $status)]);
    actingAsRole(Role::Admin);
    $this->getJson('/admin/sekolah-ref/cari?q=kebangsaan')->assertStatus(503)->assertJsonPath('message', fn ($m) => str_contains($m, $fragment));
})->with([[402, 'Kuota'], [429, 'Kuota'], [401, 'dikonfigurasi'], [500, 'bermasalah']]);

it('memberi pesan ramah bila key kosong tanpa memanggil API', function () {
    config(['services.apiindonesia.key' => null]);
    Http::fake();
    actingAsRole(Role::Admin);
    $this->getJson('/admin/sekolah-ref/cari?q=kebangsaan')->assertStatus(503);
    Http::assertNothingSent();
});

it('form sekolah Admin memuat kait pencarian tanpa membocorkan key', function () {
    actingAsRole(Role::Admin);
    $html = $this->get('/admin/sekolah-mitra')->assertOk()->getContent();
    expect($html)->toContain('data-school-lookup')->and($html)->not->toContain('kunci-uji')->and($html)->not->toContain('aip_live');
});
