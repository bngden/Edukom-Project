<?php

use App\Domain\Tutor\TentorNotificationLinks;
use App\Enums\Role;
use App\Models\TutorStatusChange;
use App\Models\User;
use App\Notifications\EdukomNotification;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->world = scheduleWorld();
    $this->tutor = $this->world['tutor'];
    $this->user = tutorAccount($this->tutor);
    $this->user->forceFill(['password' => 'rahasia-lama-1'])->save();
});

function tt02As(User $u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

it('AC-TN-19.1: profil hanya milik sendiri; tamu 401, tanpa profil 404', function () {
    tt02As($this->user);
    $this->getJson('/api/v1/tentor/profile')->assertOk()->assertJsonPath('data.id', $this->tutor->id)->assertJsonPath('data.code', $this->tutor->code);
    auth()->forgetGuards();
    $this->getJson('/api/v1/tentor/profile')->assertUnauthorized();
});

it('AC-TN-19.1: pengguna Tentor tanpa profil tentor dijawab 404', function () {
    actingAsRole(Role::Tentor);
    $this->getJson('/api/v1/tentor/profile')->assertNotFound();
});

it('AC-TN-19.1: peran selain Tentor ditolak 403', function (Role $r) {
    actingAsRole($r);
    $this->getJson('/api/v1/tentor/profile')->assertForbidden();
    actingAsRole($r);
    $this->putJson('/api/v1/tentor/profile', ['phone' => '0812', 'email' => 'a@b.test'])->assertForbidden();
})->with(rolesExcept(Role::Tentor));

it('AC-TN-19.2: tentor mengubah telepon dan surel (surel perlu kata sandi), tercatat di riwayat', function () {
    tt02As($this->user);
    $this->putJson('/api/v1/tentor/profile', ['phone' => '0812 3456 789', 'email' => 'baru@edukom.test'])->assertStatus(422)->assertJsonValidationErrors('current_password');
    $this->putJson('/api/v1/tentor/profile', ['phone' => '0812 3456 789', 'email' => 'baru@edukom.test', 'current_password' => 'salah'])->assertStatus(422);
    $this->putJson('/api/v1/tentor/profile', ['phone' => '0812 3456 789', 'email' => 'baru@edukom.test', 'current_password' => 'rahasia-lama-1'])->assertOk()
        ->assertJsonPath('data.phone', '0812 3456 789')->assertJsonPath('data.email', 'baru@edukom.test');
    expect($this->user->fresh()->email)->toBe('baru@edukom.test')->and($this->tutor->fresh()->email)->toBe('baru@edukom.test');
    $this->assertDatabaseHas('audit_logs', ['action' => 'tutor.contact_updated']);

    // Telepon saja tidak perlu kata sandi.
    $this->putJson('/api/v1/tentor/profile', ['phone' => '0899', 'email' => 'baru@edukom.test'])->assertOk();
});

it('AC-TN-19.2: domisili dan rekening tidak dapat diubah tentor (422) dan surel milik orang lain ditolak', function () {
    tt02As($this->user);
    $before = $this->tutor->only(['address', 'bank_name', 'bank_account_number', 'name']);
    foreach (['address' => 'Jl. Baru', 'bank_name' => 'BCA', 'bank_account_number' => '1', 'name' => 'Lain', 'latitude' => 1] as $f => $v) {
        $this->putJson('/api/v1/tentor/profile', ['phone' => '0812', 'email' => $this->user->email, $f => $v])->assertStatus(422)->assertJsonValidationErrors($f);
    }
    expect($this->tutor->fresh()->only(['address', 'bank_name', 'bank_account_number', 'name']))->toBe($before);
    $this->putJson('/api/v1/tentor/profile', ['phone' => '0812', 'email' => User::factory()->create()->email, 'current_password' => 'rahasia-lama-1'])->assertStatus(422)->assertJsonValidationErrors('email');
});

it('halaman akun dan notifikasi Tentor tampil, ubah kontak lewat form', function () {
    tt02As($this->user);
    $this->withHeaders($this->html)->get('/tentor/akun')->assertOk()->assertSee('Simpan kontak')->assertSee($this->tutor->code)->assertSee('Ganti kata sandi');
    $this->withHeaders($this->html)->put('/tentor/akun', ['phone' => '0877', 'email' => $this->user->email])->assertRedirect('/tentor/akun');
    expect($this->tutor->fresh()->phone)->toBe('0877');
    $this->withHeaders($this->html)->get('/tentor/notifikasi')->assertOk()->assertSee('Belum ada notifikasi');
    actingAsRole(Role::Admin);
    $this->withHeaders($this->html)->get('/tentor/akun')->assertForbidden();
});

it('AC-TN-19.3: notifikasi milik sendiri saja dan tautan tindakan mengarah ke /tentor', function () {
    $other = tutorAccount($this->world['tutor2']);
    $this->user->notify(new EdukomNotification('meeting.rescheduled', 'Pertemuan dipindah', 'Pindah', 'meeting', 5));
    $other->notify(new EdukomNotification('meeting.cancelled', 'Rahasia tentor lain', 'x', 'meeting', 6));
    tt02As($this->user);
    $page = $this->withHeaders($this->html)->get('/tentor/notifikasi')->assertOk()->assertSee('Pertemuan dipindah')->assertDontSee('Rahasia tentor lain');
    $list = $this->getJson('/api/v1/notifications')->assertOk()->json('data');
    expect($list)->toHaveCount(1);
    $id = $this->user->notifications()->first()->id;
    // Rute /tentor/jadwal belum ada sebelum TT1.1 → tanpa tautan, tetap bisa ditandai dibaca.
    $this->withHeaders($this->html)->post("/notifikasi/{$id}/baca")->assertRedirect();
    expect($this->user->fresh()->unreadNotifications()->count())->toBe(0);
    // Notifikasi tentor lain 404.
    $otherId = $other->notifications()->first()->id;
    $this->withHeaders($this->html)->post("/notifikasi/{$otherId}/baca")->assertNotFound();
});

it('pemetaan tautan: kejadian dikenali menjadi rute Tentor bila rutenya ada, peran lain tidak dipetakan', function () {
    Route::get('/tentor/jadwal-uji', fn () => 'ok')->name('tentor.jadwal');
    app('router')->getRoutes()->refreshNameLookups();
    expect(TentorNotificationLinks::resolve($this->user, 'meeting.rescheduled', []))->toBe('/tentor/jadwal-uji')
        ->and(TentorNotificationLinks::resolve($this->user, 'tidak.dikenal', []))->toBeNull()
        ->and(TentorNotificationLinks::resolve($this->user, 'meeting.cancelled', ['action_url' => '/tentor/lain']))->toBe('/tentor/lain')
        ->and(TentorNotificationLinks::resolve(User::factory()->create(['role' => Role::Admin]), 'meeting.cancelled', []))->toBeNull();
});

it('AC-TN-19.4: tentor nonaktif hanya boleh beranda, akun, notifikasi, laporan, dan slip', function () {
    TutorStatusChange::query()->create(['tutor_id' => $this->tutor->id, 'status' => 'inactive', 'effective_from' => '2026-11-01', 'created_by' => User::factory()->create()->id]);
    tt02As($this->user);
    $this->getJson('/api/v1/tentor/beranda')->assertOk();
    $this->getJson('/api/v1/tentor/profile')->assertOk();
    $this->withHeaders($this->html)->get('/tentor/akun')->assertOk();
    $this->withHeaders($this->html)->get('/tentor/notifikasi')->assertOk();

    // Rute jadwal/presensi/izin ditolak (diuji dengan rute uji yang memakai middleware yang sama).
    Route::middleware(['web', 'auth', 'role:tentor', 'tutor.scope'])->get('/tentor/uji-presensi', fn () => 'ok')->name('tentor.presensi.uji');
    Route::middleware(['web', 'auth', 'role:tentor', 'tutor.scope'])->get('/tentor/uji-laporan', fn () => 'ok')->name('tentor.laporan.uji');
    Route::middleware(['web', 'auth', 'role:tentor', 'tutor.scope'])->get('/tentor/uji-honorarium', fn () => 'ok')->name('tentor.honorarium.uji');
    app('router')->getRoutes()->refreshNameLookups();
    $this->withHeaders($this->html)->get('/tentor/uji-presensi')->assertForbidden();
    $this->withHeaders($this->html)->get('/tentor/uji-laporan')->assertOk();
    $this->withHeaders($this->html)->get('/tentor/uji-honorarium')->assertOk();
});

it('tentor aktif tidak terbatasi middleware tutor.scope', function () {
    Route::middleware(['web', 'auth', 'role:tentor', 'tutor.scope'])->get('/tentor/uji-presensi', fn () => 'ok')->name('tentor.presensi.uji');
    app('router')->getRoutes()->refreshNameLookups();
    tt02As($this->user);
    $this->withHeaders($this->html)->get('/tentor/uji-presensi')->assertOk();
});
