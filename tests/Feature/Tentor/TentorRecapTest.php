<?php

use App\Domain\Administration\AdministrationCompleteness;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\DocumentObligation;
use App\Models\MeetingTutor;
use App\Models\Schedule;
use App\Models\School;
use App\Models\Tutor;
use Database\Seeders\PolicyParameterSeeder;

function tt43As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'evidence_file_rule']);
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $o = DocumentObligation::query()->firstOrFail();
    $this->tutor = Tutor::query()->findOrFail($o->tutor_id);
    $this->year = $o->academic_year;
    $this->sem = Schedule::query()->firstOrFail()->semester->value;
    $this->q = "?academic_year={$this->year}&semester={$this->sem}";
    $this->user = tutorAccount($this->tutor);
    $this->other = tutorAccount(Tutor::factory()->create(['name' => 'Candra Wijaya']));
    tt43As($this->user);
});

it('AC-TN-08.1: rekap hanya milik sendiri', function () {
    $d = $this->getJson('/api/v1/tentor/recap'.$this->q)->assertOk()->json('data');
    expect($d['assignments']['total'])->toBeGreaterThan(0)->and($d['documents']['required'])->toBeGreaterThan(0);
    tt43As($this->other);
    $o = $this->getJson('/api/v1/tentor/recap'.$this->q)->assertOk()->json('data');
    expect($o['assignments']['total'])->toBe(0)->and($o['documents']['required'])->toBe(0);
});

it('AC-TN-08.1: Pertemuan sebagai pengganti masuk rekap pengganti, bukan rekap asal', function () {
    $before = $this->getJson('/api/v1/tentor/recap'.$this->q)->json('data.assignments.total');
    $otherId = Tutor::query()->where('name', 'Candra Wijaya')->value('id');
    $row = MeetingTutor::query()->where('tutor_id', $this->tutor->id)->where('is_valid_assignment', true)->firstOrFail();
    $row->update(['is_valid_assignment' => false]);
    MeetingTutor::query()->create(['meeting_id' => $row->meeting_id, 'tutor_id' => $otherId, 'is_valid_assignment' => true] + collect($row->getAttributes())->except(['id', 'meeting_id', 'tutor_id', 'is_valid_assignment', 'created_at', 'updated_at'])->all());
    expect($this->getJson('/api/v1/tentor/recap'.$this->q)->json('data.assignments.total'))->toBe($before - 1);
    tt43As($this->other);
    expect($this->getJson('/api/v1/tentor/recap'.$this->q)->json('data.assignments.total'))->toBe(1);
});

it('AC-TN-08.2/08.3: dokumen dibanding kewajiban dan kelengkapan sama dengan AD-11', function () {
    $d = $this->getJson('/api/v1/tentor/recap'.$this->q)->json('data');
    expect($d['documents'])->toHaveKeys(['required', 'submitted', 'verified', 'late', 'items'])->and($d['documents']['verified'])->toBe(0);
    $school = School::query()->findOrFail($d['completeness'][0]['school_id']);
    $ad = AdministrationCompleteness::status($this->tutor, $school, $this->year, Semester::from($this->sem));
    expect($d['completeness'][0]['status'])->toBe($ad['status'])->and($d['completeness'][0]['missing'])->toBe($ad['missing']);
});

it('AC-TN-08.4: tiap angka bertaut ke daftar asal', function () {
    $d = $this->getJson('/api/v1/tentor/recap'.$this->q)->json('data');
    expect($d['documents']['route'])->toBe('tentor.dokumen')->and($d['assignments']['items'][0])->toHaveKey('id');
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/tentor/rekap'.$this->q)->assertOk()->assertSee('Rekap administrasi saya')->assertSee(route('tentor.jadwal.show', $d['assignments']['items'][0]['id']), false);
});

it('filter bulan membatasi penugasan dan parameter wajib divalidasi', function () {
    $this->getJson('/api/v1/tentor/recap'.$this->q.'&month=2001-01')->assertOk()->assertJsonPath('data.assignments.total', 0);
    $this->getJson('/api/v1/tentor/recap')->assertStatus(422);
});

it('matriks akses', function () {
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->getJson('/api/v1/tentor/recap'.$this->q)->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->getJson('/api/v1/tentor/recap'.$this->q)->assertUnauthorized();
});
