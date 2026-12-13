<?php

use App\Domain\Attendance\AttendanceValidation;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Meeting;
use App\Models\ReplacementCase;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes', 'absent_marking_time']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->m = Meeting::query()->orderBy('date')->first();
    $this->start = Replacements::startsAt($this->m);
    $this->day = $this->m->date->toDateString();
});

function att($t, ?int $in, ?int $out, array $extra = [], ?int $tutorId = null): Attendance
{
    return Attendance::query()->create(['meeting_id' => $t->m->id, 'tutor_id' => $tutorId ?? $t->world['tutor']->id, 'check_in_at' => $in === null ? null : $t->start->addMinutes($in),
        'check_out_at' => $out === null ? null : $t->start->addMinutes($out), 'status' => AttendanceStatus::Pending] + $extra);
}

it('hanya admin yang dapat mengesahkan', function (Role $role, int $status) {
    $a = att($this, 0, 60);
    actingAsRole($role);
    $this->postJson('/api/v1/attendances/auto-validate')->assertStatus($status);
    $this->postJson("/api/v1/attendances/{$a->id}/decide", ['decision' => 'valid', 'note' => 'ok'])->assertStatus($status);
    $this->postJson('/api/v1/attendances/bulk-decide', ['ids' => [$a->id], 'decision' => 'valid', 'note' => 'ok'])->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('mengesahkan otomatis presensi lengkap, sesuai jadwal, terlambat dalam toleransi', function () {
    $a = att($this, 20, 60);
    $this->postJson('/api/v1/attendances/auto-validate')->assertOk()->assertJsonPath('data.validated', 1);
    $a->refresh();
    expect($a->status)->toBe(AttendanceStatus::Valid)->and($a->decided_via)->toBe('auto')->and($a->check_in_at->format('H:i'))->toBe($this->start->addMinutes(20)->format('H:i'));
});

it('tidak mengesahkan otomatis presensi tanpa pulang, tidak sesuai jadwal, atau pengganti', function () {
    $a = att($this, 0, null);
    $b = att($this, 0, 60, ['off_schedule' => true], $this->world['tutor2']->id);
    $this->travelTo($this->start->addHours(5));
    $this->postJson('/api/v1/attendances/auto-validate')->assertOk()->assertJsonPath('data.validated', 0);
    expect($a->fresh()->status)->toBe(AttendanceStatus::Pending)->and($b->fresh()->status)->toBe(AttendanceStatus::Pending);
});

it('terlambat melebihi toleransi menjadi Perlu Klarifikasi dan tidak dapat diputuskan sebelum ada alasan', function () {
    $a = att($this, 45, 90);
    $this->postJson('/api/v1/attendances/auto-validate')->assertOk()->assertJsonPath('data.needs_clarification', 1);
    expect($a->fresh()->status)->toBe(AttendanceStatus::NeedsClarification);
    $this->postJson("/api/v1/attendances/{$a->id}/decide", ['decision' => 'valid', 'note' => 'ok'])->assertStatus(409)->assertJsonPath('code', 'CLARIFICATION_PENDING');
    $a->forceFill(['late_reason' => 'Macet parah'])->save();
    $this->postJson("/api/v1/attendances/{$a->id}/decide", ['decision' => 'valid', 'note' => 'Alasan diterima'])->assertOk()->assertJsonPath('data.status', 'valid');
});

it('presensi dengan izin disetujui pada sesi yang sama tidak disahkan otomatis', function () {
    $a = att($this, 0, 60);
    ReplacementCase::query()->create(['meeting_id' => $this->m->id, 'original_tutor_id' => $this->world['tutor']->id, 'candidate_tutor_id' => $this->world['tutor2']->id, 'cause' => ReplacementCause::Leave, 'status' => ReplacementStatus::Approved]);
    expect(AttendanceValidation::isAutoEligible($a))->toBeFalse();
});

it('menandai Tidak Hadir setelah jam batas tanpa presensi dan tanpa izin, tanpa menduplikasi', function () {
    $this->travelTo($this->m->date->setTime(23, 59, 30));
    $n = AttendanceValidation::markAbsent();
    expect($n)->toBeGreaterThan(0)->and(AttendanceValidation::markAbsent())->toBe(0);
    $a = Attendance::query()->where('meeting_id', $this->m->id)->where('tutor_id', $this->world['tutor']->id)->first();
    expect($a->status)->toBe(AttendanceStatus::Absent)->and($a->check_in_at)->toBeNull();
    $this->getJson("/api/v1/attendances?date={$this->day}&status=absent")->assertOk()->assertJsonCount($n, 'data');
});

it('tidak menandai Tidak Hadir sebelum jam batas atau bila ada izin', function () {
    $this->travelTo($this->m->date->setTime(12, 0));
    expect(AttendanceValidation::markAbsent())->toBe(0);
    $this->travelTo($this->m->date->setTime(23, 59, 30));
    ReplacementCase::query()->create(['meeting_id' => $this->m->id, 'original_tutor_id' => $this->world['tutor']->id, 'cause' => ReplacementCause::Leave, 'status' => ReplacementStatus::WaitingAdmin]);
    AttendanceValidation::markAbsent();
    expect(Attendance::query()->where('meeting_id', $this->m->id)->where('tutor_id', $this->world['tutor']->id)->exists())->toBeFalse();
});

it('keputusan manual wajib catatan, hanya mengubah status dan catatan, dan tercatat di audit', function () {
    $a = att($this, 0, 60, ['off_schedule' => true]);
    $in = $a->check_in_at;
    $url = "/api/v1/attendances/{$a->id}/decide";
    $this->postJson($url, ['decision' => 'invalid', 'note' => ''])->assertStatus(422);
    $this->postJson($url, ['decision' => 'sah', 'note' => 'x'])->assertStatus(422);
    $this->postJson($url, ['decision' => 'invalid', 'note' => 'Bukan jadwal tentor'])->assertOk()->assertJsonPath('data.status', 'invalid');
    $a->refresh();
    expect($a->check_in_at->equalTo($in))->toBeTrue()->and($a->status_note)->toBe('Bukan jadwal tentor')->and($a->decided_by)->toBe($this->admin->id);
    expect(AuditLog::query()->where('action', 'attendance.decided')->count())->toBe(1);
});

it('keputusan ditolak dengan 409 bila status sudah diubah pengguna lain', function () {
    $a = att($this, 0, 60);
    $this->postJson("/api/v1/attendances/{$a->id}/decide", ['decision' => 'valid', 'note' => 'ok', 'expected_status' => 'pending'])->assertOk();
    $this->postJson("/api/v1/attendances/{$a->id}/decide", ['decision' => 'invalid', 'note' => 'telat', 'expected_status' => 'pending'])->assertStatus(409)->assertJsonPath('code', 'ATTENDANCE_STATE_CONFLICT');
});

it('pengesahan massal memproses yang berhak dan melaporkan yang dilewati', function () {
    $a = att($this, 0, 60);
    $b = att($this, 0, 60, [], $this->world['tutor2']->id);
    $b->forceFill(['status' => AttendanceStatus::Invalid])->save();
    $r = $this->postJson('/api/v1/attendances/bulk-decide', ['ids' => [$a->id, $b->id], 'decision' => 'valid', 'note' => 'Massal'])->assertOk()->json('data');
    expect($r['decided'])->toBe([$a->id])->and($r['skipped'])->toBe([$b->id]);
    $this->postJson('/api/v1/attendances/bulk-decide', ['ids' => [], 'decision' => 'valid', 'note' => 'x'])->assertStatus(422);
});

it('halaman presensi menyediakan sahkan otomatis, massal, dan formulir keputusan', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $a = att($this, 0, 60);
    $this->withHeaders($h)->get("/admin/presensi?date={$this->day}")->assertOk()->assertSee('Sahkan otomatis')->assertSee('Penetapan massal');
    $this->withHeaders($h)->get("/admin/presensi/{$a->id}")->assertOk()->assertSee('Simpan keputusan')->assertSee('Laporan Pertemuan');
    $this->withHeaders($h)->post("/admin/presensi/{$a->id}/putuskan", ['decision' => 'valid', 'note' => 'ok'])->assertRedirect();
    expect($a->fresh()->status)->toBe(AttendanceStatus::Valid);
    $b = att($this, 0, 60, [], $this->world['tutor2']->id);
    $this->withHeaders($h)->post('/admin/presensi/putuskan-massal', ['ids' => [$b->id], 'decision' => 'invalid', 'note' => 'm'])->assertRedirect();
    expect($b->fresh()->status)->toBe(AttendanceStatus::Invalid);
    $this->withHeaders($h)->post('/admin/presensi/sahkan-otomatis')->assertRedirect();
});
