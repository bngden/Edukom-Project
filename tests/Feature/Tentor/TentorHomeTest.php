<?php

use App\Domain\Tutor\CurrentTutor;
use App\Enums\Role;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Notifications\EdukomNotification;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->m = Meeting::query()->orderBy('date')->firstOrFail();
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->tutor = $this->world['tutor'];
    $this->user = tutorAccount($this->tutor);
});

it('mengarahkan Tentor dari /beranda ke /tentor dan hanya Tentor yang boleh masuk', function (Role $role, int $status) {
    if ($role === Role::Tentor) {
        auth()->forgetGuards();
        $this->actingAs($this->user, 'web');
        $this->withHeaders($this->html)->get('/beranda')->assertRedirect('/tentor');
    } else {
        actingAsRole($role);
    }
    $this->withHeaders($this->html)->get('/tentor')->assertStatus($status);
    $this->getJson('/api/v1/tentor/beranda')->assertStatus($status);
})->with([[Role::Tentor, 200], [Role::Admin, 403], [Role::Owner, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('tamu ditolak', function () {
    auth()->forgetGuards();
    $this->getJson('/api/v1/tentor/beranda')->assertUnauthorized();
    $this->withHeaders($this->html)->get('/tentor')->assertRedirect('/login');
});

it('Tentor tanpa profil tentor dijawab 404', function () {
    actingAsRole(Role::Tentor);
    $this->getJson('/api/v1/tentor/beranda')->assertNotFound();
    $this->withHeaders($this->html)->get('/tentor')->assertNotFound();
});

it('beranda memuat Pertemuan hari ini milik tentor itu saja', function () {
    $this->travelTo($this->m->date->setTime(6, 0));
    auth()->forgetGuards();
    $this->actingAs($this->user, 'web');
    $d = $this->getJson('/api/v1/tentor/beranda')->assertOk()->json('data');
    expect($d['tutor']['id'])->toBe($this->tutor->id)->and($d['today'])->toHaveCount(1)->and($d['today'][0]['id'])->toBe($this->m->id)
        ->and($d['today'][0]['school'])->toBe($this->world['school']->name)->and($d['today'][0]['starts_at'])->toBe('07:30');
    $this->withHeaders($this->html)->get('/tentor')->assertOk()->assertSee('Pertemuan hari ini')->assertSee($this->world['school']->name)->assertSee('Pekerjaan tertunda');

    // Tentor lain tidak melihat Pertemuan itu.
    $other = tutorAccount($this->world['tutor2']);
    auth()->forgetGuards();
    $this->actingAs($other, 'web');
    $this->getJson('/api/v1/tentor/beranda')->assertOk()->assertJsonPath('data.today', []);
    $this->withHeaders($this->html)->get('/tentor')->assertSee('Tidak ada Pertemuan hari ini');
});

it('hak atas Pertemuan mengikuti Penugasan Sah dan Pertemuan tentor lain dijawab 404', function () {
    expect(CurrentTutor::meetings($this->tutor)->count())->toBeGreaterThan(0)->and(CurrentTutor::meeting($this->tutor, $this->m->id)->id)->toBe($this->m->id);
    MeetingTutor::query()->where('meeting_id', $this->m->id)->update(['is_valid_assignment' => false]);
    expect(fn () => CurrentTutor::meeting($this->tutor, $this->m->id))->toThrow(ModelNotFoundException::class);
    expect(CurrentTutor::meetings($this->world['tutor2'])->whereKey($this->m->id)->exists())->toBeFalse();
});

it('pekerjaan tertunda memuat notifikasi belum dibaca dan tautannya ada di menu', function () {
    $this->user->notify(new EdukomNotification('x.event', 'Judul', 'Pesan'));
    auth()->forgetGuards();
    $this->actingAs($this->user, 'web');
    $p = $this->getJson('/api/v1/tentor/beranda')->assertOk()->json('data.pending');
    expect(collect($p)->pluck('key')->all())->toContain('notifications');
    $this->withHeaders($this->html)->get('/tentor')->assertOk()->assertSee('Notifikasi belum dibaca')->assertSee('Beranda')->assertSee('Jadwal')->assertSee('Presensi')->assertSee('Izin')->assertSee('Akun');
});
