<?php

use App\Domain\Attendance\AttendanceCorrections;
use App\Domain\Attendance\Attendances;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\CorrectionKind;
use App\Enums\CorrectionStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\AttendanceAttempt;
use App\Models\Meeting;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes', 'attendance_correction_deadline_days']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->m = Meeting::query()->orderBy('date')->first();
    $this->start = Replacements::startsAt($this->m);
    $this->att = Attendance::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor']->id, 'check_in_at' => $this->start, 'status' => AttendanceStatus::Pending]);
    $this->c = AttendanceCorrections::submit($this->m, $this->world['tutor'], ['kind' => CorrectionKind::ForgotCheckOut, 'reason' => 'Lupa menekan tombol pulang', 'school_sheet_attached' => true]);
});

it('pengajuan baru memberi notifikasi kepada Admin', function () {
    expect(DB::table('notifications')->where('notifiable_id', $this->admin->id)->where('data', 'like', '%attendance_correction.submitted%')->count())->toBe(1);
});

it('hanya admin yang dapat melihat dan memutuskan koreksi', function (Role $role, int $status) {
    actingAsRole($role);
    $this->getJson('/api/v1/attendance-corrections')->assertStatus($status);
    $this->getJson("/api/v1/attendance-corrections/{$this->c->id}")->assertStatus($status);
    $this->postJson("/api/v1/attendance-corrections/{$this->c->id}/decide", ['decision' => 'info_requested', 'note' => 'Mohon bukti'])->assertStatus($status);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/admin/koreksi-presensi')->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('rincian memuat alasan, penanda lembar fisik, data presensi, dan catatan percobaan', function () {
    AttendanceAttempt::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor']->id, 'type' => 'out', 'attempted_at' => $this->start->addHour(), 'accepted' => false, 'reject_reason' => 'Sinyal lemah']);
    $d = $this->getJson("/api/v1/attendance-corrections/{$this->c->id}")->assertOk()->json('data');
    expect($d['reason'])->toBe('Lupa menekan tombol pulang')->and($d['school_sheet_attached'])->toBeTrue()->and($d['attendance']['check_in_at'])->toBe($this->start->format('H:i'))
        ->and($d['attempts'][0]['reject_reason'])->toBe('Sinyal lemah');
});

it('diterima: sesi Sah dan Dikoreksi, jam pulang koreksi diisi, data asli tidak berubah', function () {
    $out = $this->start->addHour()->format('H.i');
    $this->postJson("/api/v1/attendance-corrections/{$this->c->id}/decide", ['decision' => 'accepted', 'note' => 'Sesuai lembar fisik', 'corrected_check_out' => $out])->assertOk()->assertJsonPath('data.status', 'accepted');
    $a = $this->att->fresh();
    expect($a->status)->toBe(AttendanceStatus::Valid)->and($a->corrected)->toBeTrue()->and($a->check_out_at)->toBeNull()->and($a->corrected_check_out_at->format('H.i'))->toBe($out);
    expect(Attendances::flags($a))->toContain('corrected')->not->toContain('missing_checkout');
});

it('diterima pada lupa pulang wajib jam pulang koreksi setelah jam masuk', function () {
    $url = "/api/v1/attendance-corrections/{$this->c->id}/decide";
    $this->postJson($url, ['decision' => 'accepted', 'note' => 'ok'])->assertStatus(422);
    $this->postJson($url, ['decision' => 'accepted', 'note' => 'ok', 'corrected_check_out' => $this->start->subHour()->format('H:i')])->assertStatus(422);
    expect($this->c->fresh()->status)->toBe(CorrectionStatus::Pending);
});

it('ditolak: sesi Tidak Sah; catatan wajib; tidak dapat diputuskan dua kali', function () {
    $url = "/api/v1/attendance-corrections/{$this->c->id}/decide";
    $this->postJson($url, ['decision' => 'rejected', 'note' => ''])->assertStatus(422);
    $this->postJson($url, ['decision' => 'rejected', 'note' => 'Bukti tidak cukup'])->assertOk();
    expect($this->att->fresh()->status)->toBe(AttendanceStatus::Invalid);
    $this->postJson($url, ['decision' => 'accepted', 'note' => 'x', 'corrected_check_out' => '10:00'])->assertStatus(409)->assertJsonPath('code', 'CORRECTION_STATE_CONFLICT');
});

it('minta informasi tambahan tidak mengubah sesi; tentor melengkapi lalu kembali menunggu', function () {
    $this->postJson("/api/v1/attendance-corrections/{$this->c->id}/decide", ['decision' => 'info_requested', 'note' => 'Mohon foto lembar fisik'])->assertOk()->assertJsonPath('data.status', 'info_requested');
    expect($this->att->fresh()->status)->toBe(AttendanceStatus::Pending);
    AttendanceCorrections::provideInfo($this->c->fresh(), 'Foto terlampir');
    expect($this->c->fresh()->status)->toBe(CorrectionStatus::Pending)->and($this->c->fresh()->extra_info)->toBe('Foto terlampir');
    expect(fn () => AttendanceCorrections::provideInfo($this->c->fresh(), 'lagi'))->toThrow(ApiException::class);
});

it('koreksi lupa presensi masuk tanpa data presensi membentuk sesi Sah Dikoreksi', function () {
    $c = AttendanceCorrections::submit($this->m, $this->world['tutor2'], ['kind' => CorrectionKind::ForgotCheckIn, 'reason' => 'HP rusak']);
    $this->postJson("/api/v1/attendance-corrections/{$c->id}/decide", ['decision' => 'accepted', 'note' => 'Diverifikasi sekolah'])->assertOk();
    $a = Attendance::query()->where('meeting_id', $this->m->id)->where('tutor_id', $this->world['tutor2']->id)->first();
    expect($a->status)->toBe(AttendanceStatus::Valid)->and($a->corrected)->toBeTrue();
});

it('pengajuan melewati batas hari ditolak dan lembar fisik bukan syarat', function () {
    $this->travelTo($this->m->date->addDays(61)->setTime(12, 0));
    expect(fn () => AttendanceCorrections::submit($this->m, $this->world['tutor2'], ['kind' => CorrectionKind::Other, 'reason' => 'x']))->toThrow(ApiException::class);
    $this->travelTo('2026-11-25 10:00:00');
    $c = AttendanceCorrections::submit($this->m, $this->world['tutor2'], ['kind' => CorrectionKind::Other, 'reason' => 'Tanpa lembar', 'school_sheet_attached' => false]);
    $this->postJson("/api/v1/attendance-corrections/{$c->id}/decide", ['decision' => 'accepted', 'note' => 'ok'])->assertOk();
});

it('halaman antrean dan tinjauan tampil, keputusan lewat formulir', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($h)->get('/admin/koreksi-presensi')->assertOk()->assertSee($this->world['tutor']->name)->assertSee('Lupa Presensi Pulang');
    $this->withHeaders($h)->get("/admin/koreksi-presensi/{$this->c->id}")->assertOk()->assertSee('Lupa menekan tombol pulang')->assertSee('lembar presensi fisik');
    $this->withHeaders($h)->post("/admin/koreksi-presensi/{$this->c->id}/putuskan", ['decision' => 'rejected', 'note' => 'Tidak valid'])->assertRedirect(route('admin.koreksi-presensi'));
    expect($this->c->fresh()->status)->toBe(CorrectionStatus::Rejected);
});
