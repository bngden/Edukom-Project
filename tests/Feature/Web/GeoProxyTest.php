<?php

use App\Enums\Role;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    config(['services.geoapify.key' => 'kunci-uji']);
});

it('menolak tamu', function () {
    $this->getJson('/geo/cari?q=malioboro')->assertUnauthorized();
});

it('mencari alamat dan mengubah [lon, lat] menjadi lat/lng', function () {
    Http::fake(['api.geoapify.com/*' => Http::response(['features' => [[
        'geometry' => ['type' => 'Point', 'coordinates' => [110.3657751, -7.7932485]],
        'properties' => ['formatted' => 'Jalan Malioboro', 'result_type' => 'street'],
    ]]])]);
    actingAsRole(Role::Admin);

    $this->getJson('/geo/cari?q=malioboro')->assertOk()
        ->assertJsonPath('results.0.lat', -7.7932485)->assertJsonPath('results.0.lng', 110.3657751);

    // Permintaan kedua dengan teks sama datang dari cache: tidak memakai kredit lagi.
    $this->getJson('/geo/cari?q=Malioboro')->assertOk();
    Http::assertSentCount(1);
    Http::assertSent(fn ($r) => str_contains($r->url(), 'countrycode:id') || str_contains($r->url(), 'countrycode%3Aid'));
});

it('menolak pencarian terlalu pendek tanpa memanggil API', function () {
    Http::fake();
    actingAsRole(Role::Admin);

    $this->getJson('/geo/cari?q=ab')->assertUnprocessable();
    Http::assertNothingSent();
});

it('mengubah titik menjadi alamat dan menyimpannya di cache', function () {
    Http::fake(['api.geoapify.com/*' => Http::response(['features' => [[
        'geometry' => ['coordinates' => [110.37, -7.79]], 'properties' => ['formatted' => 'Rusunawa'],
    ]]])]);
    actingAsRole(Role::Tentor);

    $this->getJson('/geo/alamat?lat=-7.7956&lng=110.3695')->assertOk()->assertJsonPath('result.label', 'Rusunawa');
    $this->getJson('/geo/alamat?lat=-7.7956&lng=110.3695')->assertOk();
    Http::assertSentCount(1);
});

it('menghitung rute dengan jarak meter, durasi detik, dan garis [lat, lng]', function () {
    Http::fake(['api.geoapify.com/*' => Http::response(['features' => [[
        'geometry' => ['type' => 'MultiLineString', 'coordinates' => [[[110.369, -7.795], [110.368, -7.796]]]],
        'properties' => ['distance' => 1557, 'time' => 142.8],
    ]]])]);
    actingAsRole(Role::Kurir);

    $this->getJson('/geo/rute?from_lat=-7.7956&from_lng=110.3695&to_lat=-7.8014&to_lng=110.3647')->assertOk()
        ->assertJsonPath('route.distance_m', 1557)->assertJsonPath('route.duration_s', 143)
        ->assertJsonPath('route.line.0.0', [-7.795, 110.369]);
});

it('mengembalikan 503 yang ramah saat key kosong atau API gagal, tanpa membocorkan key', function () {
    actingAsRole(Role::Admin);
    config(['services.geoapify.key' => null]);
    $this->getJson('/geo/cari?q=malioboro')->assertStatus(503)->assertJsonPath('message', 'Layanan peta belum dikonfigurasi.');

    config(['services.geoapify.key' => 'kunci-uji']);
    Http::fake(['api.geoapify.com/*' => Http::response([], 429)]);
    $this->getJson('/geo/cari?q=borobudur')->assertStatus(503)->assertSee('Kuota');
});

it('form tambah dan ubah tentor menampilkan peta dengan hook input lama', function () {
    actingAsRole(Role::Admin);
    $tutor = App\Models\Tutor::factory()->create();

    foreach (['/admin/tentor', "/admin/tentor/{$tutor->id}"] as $url) {
        $this->get($url)->assertOk()
            ->assertSee('data-location-picker', false)->assertSee('data-location-map', false)
            ->assertSee('name="address"', false)->assertSee('name="latitude"', false)->assertSee('name="longitude"', false)
            ->assertDontSee('data-location-radius', false);
    }
});
