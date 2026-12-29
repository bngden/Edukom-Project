<?php

use App\Enums\Role;
use App\Models\NationalHoliday;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function fakeLibur(array $rows, int $status = 200): void
{
    Http::fake(['use.apiindonesia.id/*' => Http::response(['success' => true, 'data' => $rows], $status)]);
}

function liburRow(string $id, string $date, string $name, string $type = 'nasional'): array
{
    return ['id' => $id, 'date' => $date, 'name' => $name, 'type' => $type, 'is_joint_leave' => $type === 'cuti_bersama' ? 1 : 0, 'is_active' => 1];
}

beforeEach(function () {
    Cache::flush();
    config(['services.apiindonesia.key' => 'kunci-uji']);
});

it('menyalin libur, termasuk cuti bersama, dan aman diulang', function () {
    fakeLibur([liburRow('a1', '2026-12-25', 'Hari Natal'), liburRow('a2', '2026-12-24', 'Cuti Bersama Natal', 'cuti_bersama')]);

    $this->artisan('holidays:sync 2026')->assertSuccessful();
    $this->artisan('holidays:sync 2026')->assertSuccessful();

    expect(NationalHoliday::count())->toBe(2)
        ->and(NationalHoliday::whereDate('date', '2026-12-24')->first()->type)->toBe('cuti_bersama')
        ->and(NationalHoliday::whereDate('date', '2026-12-25')->first()->external_id)->toBe('a1');
});

it('tidak menimpa libur manual dan memperbarui nama libur hasil sinkron', function () {
    NationalHoliday::factory()->create(['date' => '2026-12-25', 'name' => 'Natal (manual)']);
    NationalHoliday::factory()->create(['date' => '2026-12-24', 'name' => 'Lama', 'external_id' => 'a2', 'type' => 'nasional']);
    fakeLibur([liburRow('a1', '2026-12-25', 'Hari Natal'), liburRow('a2', '2026-12-24', 'Cuti Bersama Natal', 'cuti_bersama')]);

    $this->artisan('holidays:sync 2026')->assertSuccessful();

    expect(NationalHoliday::whereDate('date', '2026-12-25')->first()->name)->toBe('Natal (manual)')
        ->and(NationalHoliday::whereDate('date', '2026-12-24')->first()->name)->toBe('Cuti Bersama Natal');
});

it('tahun kosong tidak menghapus apa pun', function () {
    NationalHoliday::factory()->create(['date' => '2028-08-17', 'name' => 'Kemerdekaan']);
    fakeLibur([]);
    $this->artisan('holidays:sync 2028')->assertSuccessful();
    expect(NationalHoliday::count())->toBe(1);
});

it('API gagal membuat perintah gagal dan tidak menghapus apa pun', function () {
    NationalHoliday::factory()->create(['date' => '2028-08-17', 'name' => 'Kemerdekaan']);
    Http::fake(['use.apiindonesia.id/*' => Http::response(['error' => 'q'], 402)]);
    $this->artisan('holidays:sync 2028')->assertFailed();
    expect(NationalHoliday::count())->toBe(1);
});

it('Admin menyinkronkan lewat tombol dan melihat jenisnya; peran lain ditolak', function () {
    fakeLibur([liburRow('a2', '2026-12-24', 'Cuti Bersama Natal', 'cuti_bersama')]);
    actingAsRole(Role::Admin);

    $this->post('/admin/kesepakatan-kalender/libur/sinkron', ['tahun_libur' => 2026])
        ->assertRedirect()->assertSessionHas('status');
    $this->get('/admin/kesepakatan-kalender?tab=libur&tahun_libur=2026')->assertOk()->assertSee('Cuti bersama')->assertSee('Sinkronkan dari API Indonesia');

    actingAsRole(Role::Tentor);
    $this->post('/admin/kesepakatan-kalender/libur/sinkron', ['tahun_libur' => 2026])->assertForbidden();
});

it('tombol memberi pesan ramah bila kuota habis dan data lama tetap', function () {
    NationalHoliday::factory()->create(['date' => '2026-08-17', 'name' => 'Kemerdekaan']);
    Http::fake(['use.apiindonesia.id/*' => Http::response([], 429)]);
    actingAsRole(Role::Admin);

    $this->post('/admin/kesepakatan-kalender/libur/sinkron', ['tahun_libur' => 2026])->assertSessionHas('error');
    expect(NationalHoliday::count())->toBe(1);
});
