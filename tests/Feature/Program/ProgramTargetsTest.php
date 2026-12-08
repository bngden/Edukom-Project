<?php

use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Models\Meeting;
use App\Models\ScheduleAgreement;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    // Rabu, 25 Nov 2026. Baris kesepakatan Senin 07.30 → Pertemuan 30 Nov, 7 Des, 14 Des.
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes']);
    $this->world = scheduleWorld();
});

function targetsUrl(array $w, string $query = 'academic_year=2026/2027&semester=odd'): string
{
    return "/api/v1/schools/{$w['school']->id}/program-targets?{$query}";
}

function publishedSchedule(array $w): int
{
    $id = readySchedule($w);
    test()->postJson(scheduleUrl($w, $id, '/publish'))->assertOk();

    return $id;
}

it('menampilkan target, Terbit, dan Terlaksana per kelompok × program', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $w['program']->update(['planned_meetings' => 16]);
    publishedSchedule($w);

    $data = $this->getJson(targetsUrl($w))->assertOk()->json('data');

    expect($data['agreement_id'])->toBe($w['agreement']->id)
        ->and($data['schedule']['status'])->toBe('published')
        ->and($data['rows'])->toHaveCount(1)
        ->and($data['rows'][0])->toMatchArray([
            'group' => 'Kelompok A', 'program' => 'TIK-DASAR', 'target' => 16,
            'published' => 3, 'shortfall' => 13, 'unmet' => true,
        ])
        ->and($data['rows'][0]['completed'])->toBeNull()
        ->and($data['unmet_count'])->toBe(1);
});

it('Pertemuan Dibatalkan tidak dihitung', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $w['program']->update(['planned_meetings' => 3]);
    $id = publishedSchedule($w);

    $this->getJson(targetsUrl($w))->assertOk()->assertJsonPath('data.rows.0.published', 3)->assertJsonPath('data.rows.0.unmet', false);

    Meeting::query()->where('schedule_id', $id)->orderBy('date')->first()->update(['status' => MeetingStatus::Cancelled]);

    $this->getJson(targetsUrl($w))->assertOk()
        ->assertJsonPath('data.rows.0.published', 2)
        ->assertJsonPath('data.rows.0.shortfall', 1)
        ->assertJsonPath('data.rows.0.unmet', true);
});

it('peringatan Target Belum Terpenuhi muncul lalu hilang saat target tercapai', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $w['program']->update(['planned_meetings' => 4]);
    publishedSchedule($w);

    $this->getJson(targetsUrl($w))->assertJsonPath('data.rows.0.unmet', true)->assertJsonPath('data.unmet_count', 1);

    $w['program']->update(['planned_meetings' => 3]);

    $this->getJson(targetsUrl($w))->assertJsonPath('data.rows.0.unmet', false)->assertJsonPath('data.unmet_count', 0);
});

it('jadwal yang belum terbit tidak dihitung Terbit', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    readySchedule($w);

    $this->getJson(targetsUrl($w))->assertOk()
        ->assertJsonPath('data.schedule.status', 'ready')
        ->assertJsonPath('data.rows.0.published', 0)
        ->assertJsonPath('data.rows.0.unmet', true);
});

it('kesepakatan tanpa jadwal tetap menampilkan baris dengan Terbit 0', function () {
    actingAsRole(Role::Admin);

    $this->getJson(targetsUrl($this->world))->assertOk()
        ->assertJsonPath('data.schedule', null)
        ->assertJsonPath('data.rows.0.published', 0);
});

it('mengabaikan kesepakatan versi lama', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    publishedSchedule($w);

    $newer = ScheduleAgreement::factory()->for($w['school'])->filled()->create(['supersedes_id' => $w['agreement']->id]);
    addAgreementRow($newer, $w['group'], $w['program'], 2, '07:30:00');

    $data = $this->getJson(targetsUrl($w))->assertOk()->json('data');

    expect($data['agreement_id'])->toBe($newer->id)
        ->and($data['schedule'])->toBeNull()
        ->and($data['rows'][0]['published'])->toBe(0);
});

it('sekolah atau periode tanpa kesepakatan menghasilkan daftar kosong', function () {
    actingAsRole(Role::Admin);

    $this->getJson(targetsUrl($this->world, 'academic_year=2030/2031&semester=even'))->assertOk()
        ->assertJsonPath('data.agreement_id', null)
        ->assertJsonPath('data.rows', [])
        ->assertJsonPath('data.unmet_count', 0);
});

it('menolak parameter yang tidak valid', function () {
    actingAsRole(Role::Admin);

    $this->getJson(targetsUrl($this->world, 'academic_year=2026&semester=odd'))->assertStatus(422)->assertJsonPath('code', 'VALIDATION_ERROR');
    $this->getJson(targetsUrl($this->world, 'academic_year=2026/2027&semester=lain'))->assertStatus(422);
    $this->getJson(targetsUrl($this->world, ''))->assertStatus(422);
});

it('menolak role selain admin', function (Role $role) {
    actingAsRole($role);

    $this->getJson(targetsUrl($this->world))->assertForbidden();
})->with('all_roles_except_admin');

it('menolak pengguna yang belum login', function () {
    $this->getJson(targetsUrl($this->world))->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('halaman Program memuat panel Pemantauan Target', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $w['program']->update(['planned_meetings' => 16]);
    publishedSchedule($w);

    $this->get("/admin/program?sekolah={$w['school']->id}&tahun=2026/2027&semester=odd")->assertOk()
        ->assertSee('Pemantauan Target')
        ->assertSee('Kelompok A')
        ->assertSee('Target Belum Terpenuhi')
        ->assertSee('Belum tersedia')
        ->assertSee('Jadwal Terbit');

    $w['program']->update(['planned_meetings' => 3]);

    $this->get("/admin/program?sekolah={$w['school']->id}&tahun=2026/2027&semester=odd")->assertOk()
        ->assertSee('Semua target terpenuhi')
        ->assertDontSee('Target Belum Terpenuhi');
});

it('halaman Program memakai peringatan kuning selama jadwal belum terbit', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $w['program']->update(['planned_meetings' => 16]);
    $url = "/admin/program?sekolah={$w['school']->id}&tahun=2026/2027&semester=odd";

    // Belum ada jadwal.
    $this->get($url)->assertOk()
        ->assertSee('Jadwal belum disusun')
        ->assertSee('Belum terbit · kurang 16')
        ->assertSee('jadwal belum terbit')
        ->assertDontSee('Target Belum Terpenuhi');

    // Siap Terbit.
    $id = readySchedule($w);
    $this->get($url)->assertOk()
        ->assertSee('Jadwal Siap Terbit')
        ->assertSee('Belum terbit · kurang 16')
        ->assertDontSee('Target Belum Terpenuhi');

    // Terbit: kekurangan menjadi peringatan merah.
    $this->postJson(scheduleUrl($w, $id, '/publish'))->assertOk();
    $this->get($url)->assertOk()
        ->assertSee('Target Belum Terpenuhi · kurang 13')
        ->assertDontSee('Belum terbit · kurang');
});

it('halaman Program tanpa kesepakatan menampilkan keterangan kosong', function () {
    actingAsRole(Role::Admin);

    $this->get("/admin/program?sekolah={$this->world['school']->id}&tahun=2030/2031&semester=even")->assertOk()
        ->assertSee('Belum ada kesepakatan jadwal');
});

it('halaman Program menolak role selain admin', function (Role $role) {
    actingAsRole($role);

    $this->get('/admin/program')->assertForbidden();
})->with('all_roles_except_admin');
