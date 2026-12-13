<?php

use App\Domain\Tutor\LessonPlans;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Meeting;
use App\Models\MeetingLessonPlan;
use App\Models\MeetingReport;
use App\Models\MeetingTutor;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'lesson_plan_deadline']);
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meeting = Meeting::query()->orderBy('date')->orderBy('starts_at')->firstOrFail();
    $this->user = tutorAccount($this->world['tutor']);
    $this->otherUser = tutorAccount($this->world['tutor2']);
    $this->url = fn ($id = null) => '/api/v1/tentor/meetings/'.($id ?? $this->meeting->id).'/lesson-plan';
    auth()->forgetGuards();
});

function tt22As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

function tt22Peer(): void
{
    MeetingTutor::query()->create(['meeting_id' => test()->meeting->id, 'tutor_id' => test()->world['tutor2']->id, 'position' => 2, 'is_valid_assignment' => true]);
}

it('AC-TN-03.1: tentor mengisi materi miliknya; GET menampilkan materi', function () {
    tt22As($this->user);
    $this->putJson(($this->url)(), ['content' => 'Pengenalan variabel'])->assertOk()->assertJsonPath('data.version', 1)->assertJsonPath('data.status', 'filled');
    $this->getJson(($this->url)())->assertOk()->assertJsonPath('data.content', 'Pengenalan variabel');
    $this->putJson(($this->url)(), ['content' => ''])->assertStatus(422);
});

it('AC-TN-03.1: materi rekan terlihat baca saja; PUT hanya mengubah milik sendiri', function () {
    tt22Peer();
    tt22As($this->otherUser);
    $this->putJson(($this->url)(), ['content' => 'Materi rekan'])->assertOk();
    tt22As($this->user);
    $r = $this->putJson(($this->url)(), ['content' => 'Materi saya'])->assertOk();
    expect($r->json('data.peers.0.content'))->toBe('Materi rekan')->and($r->json('data.content'))->toBe('Materi saya');
    expect(MeetingLessonPlan::query()->where('tutor_id', $this->world['tutor2']->id)->count())->toBe(1);
});

it('AC-TN-03.2: setiap simpan menambah versi dan tercatat audit', function () {
    tt22As($this->user);
    $this->putJson(($this->url)(), ['content' => 'A'.'bc'])->assertOk();
    $r = $this->putJson(($this->url)(), ['content' => 'Revisi'])->assertOk()->assertJsonPath('data.version', 2);
    expect($r->json('data.history'))->toHaveCount(2)->and(MeetingLessonPlan::query()->count())->toBe(2);
    expect(AuditLog::query()->where('action', 'lesson_plan.saved')->count())->toBe(2);
});

it('AC-TN-03.3: lewat tenggat bertanda Materi Belum Terisi dan satu pengingat', function () {
    $deadline = LessonPlans::deadline($this->meeting);
    $this->travelTo($deadline->subHour());
    tt22As($this->user);
    $this->getJson(($this->url)())->assertJsonPath('data.status', 'pending');
    expect(LessonPlans::sendReminders())->toBe(0);
    $this->travelTo($deadline->addHour());
    $this->getJson(($this->url)())->assertJsonPath('data.status', 'missing')->assertJsonPath('data.status_label', 'Materi Belum Terisi');
    expect(LessonPlans::sendReminders())->toBeGreaterThanOrEqual(1)->and(LessonPlans::sendReminders())->toBe(0);
    expect($this->user->notifications()->where('data->event', 'lesson_plan.missing')->count())->toBe(1);
    $this->withHeaders($this->html)->get('/tentor/jadwal/'.$this->meeting->id)->assertOk()->assertSee('Materi Belum Terisi');
});

it('AC-TN-03.4: terkunci setelah laporan dikirim', function () {
    tt22As($this->user);
    $this->putJson(($this->url)(), ['content' => 'Sebelum laporan'])->assertOk();
    MeetingReport::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor']->id, 'version' => 1, 'status' => 'submitted', 'snapshot' => [], 'submitted_at' => now()]);
    $this->putJson(($this->url)(), ['content' => 'Sesudah laporan'])->assertStatus(423);
    $this->getJson(($this->url)())->assertOk()->assertJsonPath('data.locked', true)->assertJsonPath('data.content', 'Sebelum laporan');
});

it('AC-TN-03.5: tentor asal ditolak setelah pengganti disahkan, pengganti mengisi sendiri', function () {
    MeetingTutor::query()->where('meeting_id', $this->meeting->id)->where('tutor_id', $this->world['tutor']->id)->update(['is_valid_assignment' => false]);
    MeetingTutor::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor2']->id, 'position' => 1, 'is_valid_assignment' => true]);
    tt22As($this->user);
    $this->putJson(($this->url)(), ['content' => 'Tidak boleh'])->assertNotFound();
    tt22As($this->otherUser);
    $this->putJson(($this->url)(), ['content' => 'Materi pengganti'])->assertOk();
});

it('halaman detail menampilkan formulir dan menyimpan lewat web', function () {
    tt22As($this->user);
    $this->withHeaders($this->html)->get('/tentor/jadwal/'.$this->meeting->id)->assertOk()->assertSee('Materi rencana saya')->assertSee('Simpan materi');
    $this->withHeaders($this->html)->put('/tentor/jadwal/'.$this->meeting->id.'/materi', ['content' => 'Lewat web'])->assertRedirect();
    expect(MeetingLessonPlan::query()->firstOrFail()->content)->toBe('Lewat web');
    tt22As($this->otherUser);
    $this->withHeaders($this->html)->put('/tentor/jadwal/'.$this->meeting->id.'/materi', ['content' => 'x y z'])->assertNotFound();
});

it('tentor lain 404 dan id non-angka 404', function () {
    tt22As($this->otherUser);
    $this->getJson(($this->url)())->assertNotFound();
    $this->putJson(($this->url)(), ['content' => 'abc'])->assertNotFound();
    $this->getJson(($this->url)('abc'))->assertNotFound();
});

it('matriks akses: peran lain 403, tamu 401', function (Role $r) {
    actingAsRole($r);
    $this->getJson(($this->url)())->assertForbidden();
    actingAsRole($r);
    $this->putJson(($this->url)(), ['content' => 'abc'])->assertForbidden();
})->with(rolesExcept(Role::Tentor));

it('tamu ditolak', function () {
    $this->getJson(($this->url)())->assertUnauthorized();
    $this->putJson(($this->url)(), ['content' => 'abc'])->assertUnauthorized();
});
