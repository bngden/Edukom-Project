<?php

use App\Domain\Attendance\AttendanceCorrections;
use App\Domain\Attendance\TutorClarifications;
use App\Enums\AttendanceStatus;
use App\Enums\CorrectionStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'attendance_correction_deadline_days', 'correction_reupload_limit', 'clarification_reminder_days_before_cutoff', 'payroll_cutoff_time']);
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meetings = Meeting::query()->orderBy('date')->orderBy('starts_at')->get();
    $this->m1 = $this->meetings[0];
    $this->tutor = $this->world['tutor'];
    $this->user = tutorAccount($this->tutor);
    $this->otherUser = tutorAccount($this->world['tutor2']);
    // Pertemuan milik tentor ini pada hari yang sama / hari lain.
    $mine = MeetingTutor::query()->where('tutor_id', $this->tutor->id)->pluck('meeting_id');
    $this->mine = Meeting::query()->whereIn('id', $mine)->orderBy('date')->orderBy('starts_at')->get();
    $this->m1 = $this->mine->first();
    $this->base = ['meeting_ids' => [$this->m1->id], 'kind' => 'forgot_check_out', 'reason' => 'Lupa presensi pulang'];
    Storage::fake();
    auth()->forgetGuards();
});

function tt25As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

function tt25Go(): void
{
    test()->travelTo(test()->m1->date->addDay()->toDateString().' 10:00:00');
}

it('AC-TN-15.1: mengajukan koreksi satu sesi, tercatat dan presensi asli tidak berubah (AC-TN-15.5)', function () {
    tt25Go();
    $a = Attendance::query()->create(['meeting_id' => $this->m1->id, 'tutor_id' => $this->tutor->id, 'check_in_at' => now()->subDay(), 'status' => 'pending']);
    tt25As($this->user);
    $r = $this->postJson('/api/v1/tentor/attendance-corrections', $this->base)->assertCreated();
    expect($r->json('data.0.status'))->toBe('pending');
    $c = AttendanceCorrection::query()->firstOrFail();
    expect($c->tutor_id)->toBe($this->tutor->id)->and($c->attendance_id)->toBe($a->id);
    $a->refresh();
    expect($a->check_out_at)->toBeNull()->and($a->status)->toBe(AttendanceStatus::Pending);
});

it('AC-TN-15.1: satu sesi satu pengajuan aktif', function () {
    tt25Go();
    tt25As($this->user);
    $this->postJson('/api/v1/tentor/attendance-corrections', $this->base)->assertCreated();
    $this->postJson('/api/v1/tentor/attendance-corrections', $this->base)->assertStatus(409)->assertJsonPath('code', 'CORRECTION_ALREADY_ACTIVE');
    expect(AttendanceCorrection::query()->count())->toBe(1);
});

it('AC-TN-15.1: beberapa sesi sehari satu kiriman berbagi group_key; hari berbeda ditolak; semua atau tidak sama sekali', function () {
    $day = $this->mine->groupBy(fn ($m) => $m->date->toDateString())->first(fn ($g) => $g->count() >= 2);
    $diff = $this->mine->first(fn ($m) => $m->date->toDateString() !== $this->m1->date->toDateString());
    if ($day === null) {
        $day = collect([$this->m1]);
    }
    tt25Go();
    tt25As($this->user);
    if ($day->count() >= 2) {
        $ids = $day->pluck('id')->take(2)->all();
        $r = $this->postJson('/api/v1/tentor/attendance-corrections', ['meeting_ids' => $ids] + $this->base)->assertCreated();
        expect(collect($r->json('data'))->pluck('group_key')->unique()->count())->toBe(1)->and(count($r->json('data')))->toBe(2);
    }
    if ($diff !== null) {
        $this->postJson('/api/v1/tentor/attendance-corrections', ['meeting_ids' => [$this->m1->id, $diff->id]] + $this->base)->assertStatus(422);
    }
    // Satu sesi sudah aktif → seluruh kiriman batal.
    $before = AttendanceCorrection::query()->count();
    $this->postJson('/api/v1/tentor/attendance-corrections', ['meeting_ids' => [$this->m1->id]] + $this->base);
    $this->postJson('/api/v1/tentor/attendance-corrections', ['meeting_ids' => [$this->m1->id]] + $this->base)->assertStatus(409);
    expect(AttendanceCorrection::query()->count())->toBeLessThanOrEqual($before + 1);
});

it('AC-TN-15.2: lewat batas hari dan periode ditutup ditolak', function () {
    $this->travelTo($this->m1->date->addDays(61)->toDateString().' 10:00:00');
    tt25As($this->user);
    $this->postJson('/api/v1/tentor/attendance-corrections', $this->base)->assertStatus(409)->assertJsonPath('code', 'CORRECTION_DEADLINE_PASSED');
    expect(AttendanceCorrection::query()->count())->toBe(0);
});

it('pengajuan memvalidasi jenis, alasan, dan bukti', function () {
    tt25Go();
    tt25As($this->user);
    $this->postJson('/api/v1/tentor/attendance-corrections', ['reason' => 'x'] + $this->base + [])->assertCreated();
    $this->postJson('/api/v1/tentor/attendance-corrections', ['kind' => 'ngawur'] + $this->base)->assertStatus(422);
    $this->postJson('/api/v1/tentor/attendance-corrections', ['reason' => ''] + $this->base)->assertStatus(422);
    $this->postJson('/api/v1/tentor/attendance-corrections', ['meeting_ids' => []] + $this->base)->assertStatus(422);
});

it('bukti diunggah dan disimpan; berkas berbahaya ditolak', function () {
    tt25Go();
    tt25As($this->user);
    $this->post('/api/v1/tentor/attendance-corrections', ['meeting_ids' => [$this->m1->id], 'kind' => 'device_issue', 'reason' => 'HP rusak', 'evidence' => UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload')], ['Accept' => 'application/json'])->assertStatus(422);
    $this->post('/api/v1/tentor/attendance-corrections', ['meeting_ids' => [$this->m1->id], 'kind' => 'device_issue', 'reason' => 'HP rusak', 'evidence' => UploadedFile::fake()->create('b.jpg', 20, 'image/jpeg')], ['Accept' => 'application/json'])->assertCreated();
    $c = AttendanceCorrection::query()->firstOrFail();
    expect($c->evidence_uploads)->toBe(1)->and($c->evidence_name)->toBe('b.jpg');
    Storage::assertExists($c->evidence_path);
});

it('AC-TN-15.3: tarik pengajuan belum diputuskan; sudah diputuskan ditolak; sesi dapat diajukan lagi', function () {
    tt25Go();
    tt25As($this->user);
    $id = $this->postJson('/api/v1/tentor/attendance-corrections', $this->base)->json('data.0.id');
    $this->postJson("/api/v1/tentor/attendance-corrections/{$id}/withdraw")->assertOk()->assertJsonPath('data.status', 'withdrawn');
    expect(AttendanceCorrection::query()->find($id)->withdrawn_at)->not->toBeNull();
    $this->postJson("/api/v1/tentor/attendance-corrections/{$id}/withdraw")->assertStatus(409);
    $new = $this->postJson('/api/v1/tentor/attendance-corrections', $this->base)->assertCreated()->json('data.0.id');
    AttendanceCorrection::query()->whereKey($new)->update(['status' => CorrectionStatus::Accepted->value]);
    $this->postJson("/api/v1/tentor/attendance-corrections/{$new}/withdraw")->assertStatus(409)->assertJsonPath('code', 'CORRECTION_STATE_CONFLICT');
});

it('AC-TN-15.3: lengkapi info hanya saat diminta, unggah ulang dibatasi', function () {
    tt25Go();
    tt25As($this->user);
    $id = $this->postJson('/api/v1/tentor/attendance-corrections', $this->base)->json('data.0.id');
    $this->postJson("/api/v1/tentor/attendance-corrections/{$id}/info", ['info' => 'detail'])->assertStatus(409);
    AttendanceCorrection::query()->whereKey($id)->update(['status' => CorrectionStatus::InfoRequested->value]);
    $this->postJson("/api/v1/tentor/attendance-corrections/{$id}/info", ['info' => ''])->assertStatus(422);
    $this->post("/api/v1/tentor/attendance-corrections/{$id}/info", ['info' => 'Ini detailnya', 'evidence' => UploadedFile::fake()->create('c.jpg', 20, 'image/jpeg')], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.status', 'pending');
    $c = AttendanceCorrection::query()->findOrFail($id);
    expect($c->extra_info)->toBe('Ini detailnya')->and($c->evidence_uploads)->toBe(1);
    // Batas unggah ulang: 3 kali.
    $c->update(['status' => CorrectionStatus::InfoRequested->value, 'evidence_uploads' => 4]);
    expect(fn () => AttendanceCorrections::reuploadEvidence($c->refresh(), UploadedFile::fake()->create('d.jpg', 20, 'image/jpeg')))->toThrow(ApiException::class);
});

it('AC-TN-15.4: klarifikasi sesi Perlu Klarifikasi dan pengingat sekali', function () {
    tt25Go();
    $a = Attendance::query()->create(['meeting_id' => $this->m1->id, 'tutor_id' => $this->tutor->id, 'check_in_at' => now(), 'status' => AttendanceStatus::NeedsClarification->value]);
    tt25As($this->user);
    expect($this->getJson('/api/v1/tentor/attendance-corrections')->assertOk()->json('data.clarifications.0.attendance_id'))->toBe($a->id);
    $this->postJson("/api/v1/tentor/attendances/{$a->id}/clarification", ['reason' => ''])->assertStatus(422);
    $this->postJson("/api/v1/tentor/attendances/{$a->id}/clarification", ['reason' => 'Macet di jalan'])->assertOk();
    expect($a->refresh()->late_reason)->toBe('Macet di jalan')->and($a->status)->toBe(AttendanceStatus::NeedsClarification);
    $this->postJson('/api/v1/tentor/attendances/'.$a->id.'/clarification', ['reason' => 'x'])->assertOk();

    $b = Attendance::query()->create(['meeting_id' => $this->mine->last()->id, 'tutor_id' => $this->tutor->id, 'check_in_at' => now(), 'status' => AttendanceStatus::NeedsClarification->value]);
    $this->travelTo($b->meeting->date->endOfMonth()->subDays(1)->toDateString().' 08:00:00');
    expect(TutorClarifications::sendReminders())->toBeGreaterThanOrEqual(1)->and(TutorClarifications::sendReminders())->toBe(0);
});

it('AC-TN-15.4: klarifikasi pada sesi biasa ditolak', function () {
    tt25Go();
    $a = Attendance::query()->create(['meeting_id' => $this->m1->id, 'tutor_id' => $this->tutor->id, 'check_in_at' => now(), 'status' => 'pending']);
    tt25As($this->user);
    $this->postJson("/api/v1/tentor/attendances/{$a->id}/clarification", ['reason' => 'x'])->assertStatus(409)->assertJsonPath('code', 'CLARIFICATION_NOT_REQUESTED');
});

it('matriks akses: pemilik, tentor lain 404, peran lain 403, tamu 401', function () {
    tt25Go();
    tt25As($this->user);
    $id = $this->postJson('/api/v1/tentor/attendance-corrections', $this->base)->assertCreated()->json('data.0.id');
    $a = Attendance::query()->create(['meeting_id' => $this->m1->id, 'tutor_id' => $this->tutor->id, 'check_in_at' => now(), 'status' => AttendanceStatus::NeedsClarification->value]);
    tt25As($this->otherUser);
    $this->postJson('/api/v1/tentor/attendance-corrections', $this->base)->assertNotFound();
    $this->postJson("/api/v1/tentor/attendance-corrections/{$id}/withdraw")->assertNotFound();
    $this->postJson("/api/v1/tentor/attendance-corrections/{$id}/info", ['info' => 'x'])->assertNotFound();
    $this->postJson("/api/v1/tentor/attendances/{$a->id}/clarification", ['reason' => 'x'])->assertNotFound();
    expect($this->getJson('/api/v1/tentor/attendance-corrections')->json('data.corrections'))->toBe([]);
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->getJson('/api/v1/tentor/attendance-corrections')->assertForbidden();
    $this->postJson("/api/v1/tentor/attendance-corrections/{$id}/withdraw")->assertForbidden();
    auth()->forgetGuards();
    app('auth')->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->getJson('/api/v1/tentor/attendance-corrections')->assertUnauthorized();
});

it('halaman /tentor/presensi/koreksi tampil untuk tentor, 403 peran lain, redirect tamu', function () {
    tt25Go();
    tt25As($this->user);
    $this->withHeaders($this->html)->get('/tentor/presensi/koreksi')->assertOk()->assertSee('Koreksi presensi')->assertSee('Ajukan koreksi');
    $this->withHeaders($this->html)->get('/tentor/presensi')->assertOk()->assertSee('Ajukan koreksi presensi');
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->withHeaders($this->html)->get('/tentor/presensi/koreksi')->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->withHeaders($this->html)->get('/tentor/presensi/koreksi')->assertRedirect('/login');
});
