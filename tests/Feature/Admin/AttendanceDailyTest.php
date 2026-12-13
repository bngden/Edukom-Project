<?php

use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\AttendanceAttempt;
use App\Models\Meeting;
use App\Models\ReplacementCase;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meetings = Meeting::query()->orderBy('date')->get();
    $this->m = $this->meetings[0];
    $this->start = Replacements::startsAt($this->m);
    $this->day = $this->m->date->toDateString();
});

function makeAttendance($t, int $inMin, ?int $outMin = null, array $extra = []): Attendance
{
    return Attendance::query()->create(['meeting_id' => $t->m->id, 'tutor_id' => $t->world['tutor']->id, 'check_in_at' => $t->start->addMinutes($inMin),
        'check_out_at' => $outMin === null ? null : $t->start->addMinutes($outMin), 'status' => AttendanceStatus::Pending] + $extra);
}

it('hanya admin yang dapat melihat presensi', function (Role $role, int $status) {
    $a = makeAttendance($this, 0, 60);
    actingAsRole($role);
    $this->getJson("/api/v1/attendances?date={$this->day}")->assertStatus($status);
    $this->getJson("/api/v1/attendances/{$a->id}/attempts")->assertStatus($status);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get("/admin/presensi?date={$this->day}")->assertStatus($status);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get("/admin/presensi/{$a->id}")->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('menampilkan sesi, sekolah, tentor, jam masuk dan pulang, status', function () {
    makeAttendance($this, 0, 60);
    $r = $this->getJson("/api/v1/attendances?date={$this->day}")->assertOk()->json('data.0');
    expect($r['school'])->toBe($this->world['school']->name)->and($r['tutor'])->toBe($this->world['tutor']->name)->and($r['check_in_at'])->toBe($this->start->format('H:i'))
        ->and($r['check_out_at'])->toBe($this->start->addHour()->format('H:i'))->and($r['status'])->toBe('pending')->and($r['flags'])->toBe([]);
});

it('menyaring berdasarkan tanggal, sekolah, tentor, status, dan penanda', function () {
    makeAttendance($this, 40, null);
    $this->getJson('/api/v1/attendances?date=2020-01-01')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/attendances?date={$this->day}&school_id=999999")->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/attendances?date={$this->day}&school_id={$this->world['school']->id}&tutor_id={$this->world['tutor']->id}&status=pending")->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/attendances?date={$this->day}&status=valid")->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/attendances?date={$this->day}&flag=late_over_tolerance")->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/attendances?date={$this->day}&flag=late")->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/attendances?status=ngawur')->assertStatus(422);
});

it('memberi penanda Terlambat dalam toleransi, melebihi toleransi, dan Belum Presensi Pulang', function () {
    $a = makeAttendance($this, 10, null);
    $this->travelTo($this->start->addHours(5));
    $f = $this->getJson("/api/v1/attendances?date={$this->day}")->json('data.0.flags');
    expect($f)->toContain('late')->toContain('missing_checkout')->not->toContain('late_over_tolerance');
    $a->forceFill(['check_in_at' => $this->start->addMinutes(31), 'check_out_at' => $this->start->addHour()])->save();
    $f = $this->getJson("/api/v1/attendances?date={$this->day}")->json('data.0.flags');
    expect($f)->toContain('late_over_tolerance')->not->toContain('missing_checkout');
});

it('memberi penanda Tidak Sesuai Jadwal dan Tentor Pengganti', function () {
    makeAttendance($this, 0, 60, ['off_schedule' => true]);
    ReplacementCase::query()->create(['meeting_id' => $this->m->id, 'original_tutor_id' => $this->world['tutor2']->id, 'candidate_tutor_id' => $this->world['tutor']->id, 'cause' => ReplacementCause::Leave, 'status' => ReplacementStatus::Approved]);
    $f = $this->getJson("/api/v1/attendances?date={$this->day}")->json('data.0.flags');
    expect($f)->toContain('off_schedule')->toContain('substitute');
});

it('menampilkan catatan percobaan termasuk yang ditolak beserta alasannya', function () {
    $a = makeAttendance($this, 0, 60);
    AttendanceAttempt::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor']->id, 'type' => 'in', 'attempted_at' => $this->start->subMinutes(5), 'accepted' => false, 'reject_reason' => 'Di luar area sekolah', 'accuracy_meters' => 20, 'distance_meters' => 480]);
    AttendanceAttempt::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor']->id, 'type' => 'in', 'attempted_at' => $this->start, 'accepted' => true]);
    AttendanceAttempt::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor2']->id, 'type' => 'in', 'attempted_at' => $this->start, 'accepted' => true]);
    $r = $this->getJson("/api/v1/attendances/{$a->id}/attempts")->assertOk()->json('data');
    expect($r)->toHaveCount(2)->and($r[0]['accepted'])->toBeFalse()->and($r[0]['reject_reason'])->toBe('Di luar area sekolah');
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get("/admin/presensi/{$a->id}")->assertOk()->assertSee('Di luar area sekolah')->assertSee('Ditolak');
});

it('halaman harian menampilkan daftar dan keterangan kosong', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($h)->get("/admin/presensi?date={$this->day}")->assertOk()->assertSee('Tidak ada presensi');
    makeAttendance($this, 0, 60);
    $this->withHeaders($h)->get("/admin/presensi?date={$this->day}")->assertOk()->assertSee($this->world['tutor']->name)->assertSee('Percobaan');
});
