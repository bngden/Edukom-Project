<?php

use App\Domain\Attendance\AttendanceCorrections;
use App\Domain\Replacement\Replacements;
use App\Domain\Versioning\VersionTimeline;
use App\Enums\AttendanceStatus;
use App\Enums\CorrectionKind;
use App\Enums\PayrollPeriodStatus;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Meeting;
use App\Models\PayrollPeriod;
use App\Models\PolicyParameter;
use App\Models\PolicyParameterVersion;
use App\Models\ReplacementCase;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes', 'absent_marking_time', 'attendance_correction_deadline_days', 'export_row_limit']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->m = Meeting::query()->orderBy('date')->first();
    $this->start = Replacements::startsAt($this->m);
    $this->month = $this->m->date->format('Y-m');
    $this->endOfMonth = $this->m->date->endOfMonth();
    $this->att = Attendance::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor']->id, 'check_in_at' => $this->start, 'check_out_at' => $this->start->addHour(), 'status' => AttendanceStatus::Valid]);
});

function otherMonthsMeetingsDecided($t): void
{
    // Menetapkan seluruh presensi dan sesi lain di bulan tersebut agar penutupan tidak terhalang.
    Attendance::query()->whereIn('status', [AttendanceStatus::Pending, AttendanceStatus::NeedsClarification])->update(['status' => AttendanceStatus::Valid]);
}

it('hanya admin yang dapat melihat rekap dan menutup periode', function (Role $role, int $status) {
    actingAsRole($role);
    $this->getJson("/api/v1/period-recap?month={$this->month}")->assertStatus($status);
    $this->get("/api/v1/period-recap/export?month={$this->month}")->assertStatus($status);
    $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertStatus($status === 200 ? 409 : $status);
    $this->postJson('/api/v1/period-recap/reopen', ['month' => $this->month, 'reason' => 'x'])->assertStatus($status === 200 ? 409 : $status);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get("/admin/periode-rekap?month={$this->month}")->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('rekap per tentor menghitung status sesi dan angka izin dari rekap izin', function () {
    ReplacementCase::query()->create(['meeting_id' => $this->m->id, 'original_tutor_id' => $this->world['tutor']->id, 'candidate_tutor_id' => $this->world['tutor2']->id, 'cause' => ReplacementCause::Leave, 'status' => ReplacementStatus::Approved]);
    $rows = collect($this->getJson("/api/v1/period-recap?month={$this->month}")->assertOk()->json('data'))->keyBy('tutor_id');
    $r = $rows[$this->world['tutor']->id];
    expect($r['valid'])->toBe(1)->and($r['scheduled'])->toBeGreaterThan(0)->and($r['replaced_sessions'])->toBe(1)->and($rows[$this->world['tutor2']->id]['replacing_sessions'])->toBe(1);
});

it('rekap dapat disaring tentor, sekolah, dan status', function () {
    $base = "/api/v1/period-recap?month={$this->month}";
    $this->getJson($base.'&tutor_id='.$this->world['tutor']->id)->assertJsonCount(1, 'data');
    $this->getJson($base.'&school_id=999999')->assertJsonCount(0, 'data');
    expect(collect($this->getJson($base.'&status=valid')->json('data'))->pluck('tutor_id')->all())->toBe([$this->world['tutor']->id]);
    $this->getJson($base.'&status=invalid')->assertJsonCount(0, 'data');
    $this->getJson($base.'&status=ngawur')->assertStatus(422);
});

it('ekspor CSV memuat judul, penyaring, pengekspor, waktu, dan dibatasi jumlah baris', function () {
    $res = $this->get("/api/v1/period-recap/export?month={$this->month}")->assertOk();
    $csv = $res->streamedContent();
    expect($csv)->toContain('Rekap Presensi Periode')->toContain($this->admin->name)->toContain('Waktu ekspor')->toContain($this->world['tutor']->name);
    expect(AuditLog::query()->where('action', 'period_recap.exported')->count())->toBe(1);
});

it('ekspor ditolak bila melebihi batas ekspor', function () {
    Attendance::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor2']->id, 'check_in_at' => $this->start, 'check_out_at' => $this->start->addHour(), 'status' => AttendanceStatus::Valid]);
    $p = PolicyParameter::query()->where('key', 'export_row_limit')->firstOrFail();
    VersionTimeline::add((new PolicyParameterVersion(['policy_parameter_id' => $p->id, 'value' => 1, 'effective_from' => config('edukom.policy_base_date')]))->setRelation('parameter', $p), 'Uji');
    $this->get("/api/v1/period-recap/export?month={$this->month}")->assertStatus(409)->assertJsonPath('code', 'EXPORT_TOO_LARGE');
});

it('tentor nonaktif tetap tampil bila memiliki sesi sah, dan disembunyikan bila tidak', function () {
    $this->world['tutor']->statusChanges()->create(['status' => 'inactive', 'effective_from' => $this->m->date->startOfMonth()->toDateString(), 'reason' => 'Berhenti']);
    expect(collect($this->getJson("/api/v1/period-recap?month={$this->month}")->json('data'))->pluck('tutor_id'))->toContain($this->world['tutor']->id);
    $this->att->forceFill(['status' => AttendanceStatus::Invalid])->save();
    expect(collect($this->getJson("/api/v1/period-recap?month={$this->month}")->json('data'))->pluck('tutor_id'))->not->toContain($this->world['tutor']->id);
});

it('penutupan ditolak sebelum cut-off', function () {
    $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertStatus(409)->assertJsonPath('code', 'PERIOD_NOT_ENDED');
});

it('penutupan ditolak bila masih ada sesi, izin, atau koreksi belum diputuskan', function () {
    $this->travelTo($this->endOfMonth->addDay()->setTime(8, 0));
    Attendance::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor2']->id, 'check_in_at' => $this->start->addMinutes(50), 'check_out_at' => $this->start->addMinutes(90), 'status' => AttendanceStatus::NeedsClarification]);
    $res = $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertStatus(409)->assertJsonPath('code', 'PERIOD_HAS_PENDING');
    expect($res->json('errors.attendances'))->toBe(1);
    otherMonthsMeetingsDecided($this);
    ReplacementCase::query()->create(['meeting_id' => $this->m->id, 'original_tutor_id' => $this->world['tutor2']->id, 'cause' => ReplacementCause::Leave, 'status' => ReplacementStatus::WaitingAdmin]);
    $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertStatus(409)->assertJsonPath('errors.leaves', 1);
    ReplacementCase::query()->update(['status' => ReplacementStatus::Rejected]);
    $this->travelTo('2026-11-25 10:00:00');
    $c = AttendanceCorrections::submit($this->m, $this->world['tutor2'], ['kind' => CorrectionKind::Other, 'reason' => 'x']);
    $this->travelTo($this->endOfMonth->addDay()->setTime(8, 0));
    $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertStatus(409)->assertJsonPath('errors.corrections', 1);
    expect(PayrollPeriod::query()->where('month', $this->m->date->month)->first()->status)->toBe(PayrollPeriodStatus::Open);
});

it('penutupan menjadikan sesi tanpa presensi pulang Tidak Sah dan mengunci data presensi', function () {
    $other = Attendance::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor2']->id, 'check_in_at' => $this->start, 'status' => AttendanceStatus::Pending]);
    $this->travelTo($this->endOfMonth->addDay()->setTime(8, 0));
    $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertOk()->assertJsonPath('data.status', 'closed')->assertJsonPath('data.auto_invalidated_count', 1);
    expect($other->fresh()->status)->toBe(AttendanceStatus::Invalid);
    $this->postJson("/api/v1/attendances/{$this->att->id}/decide", ['decision' => 'invalid', 'note' => 'ubah'])->assertStatus(423)->assertJsonPath('code', 'LOCKED_PERIOD');
    expect($this->att->fresh()->status)->toBe(AttendanceStatus::Valid);
    $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertStatus(409)->assertJsonPath('code', 'PERIOD_STATE_CONFLICT');
});

it('koreksi dengan jam pulang yang diterima tidak diinvalidasi saat penutupan', function () {
    $o = Attendance::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor2']->id, 'check_in_at' => $this->start, 'corrected_check_out_at' => $this->start->addHour(), 'corrected' => true, 'status' => AttendanceStatus::Valid]);
    $this->travelTo($this->endOfMonth->addDay()->setTime(8, 0));
    $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertOk()->assertJsonPath('data.auto_invalidated_count', 0);
    expect($o->fresh()->status)->toBe(AttendanceStatus::Valid);
});

it('membuka kembali periode wajib alasan dan dapat memperbaiki presensi; ditolak bila Owner sudah menyetujui', function () {
    $this->travelTo($this->endOfMonth->addDay()->setTime(8, 0));
    $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertOk();
    $this->postJson('/api/v1/period-recap/reopen', ['month' => $this->month, 'reason' => ''])->assertStatus(422);
    $this->postJson('/api/v1/period-recap/reopen', ['month' => $this->month, 'reason' => 'Salah validasi'])->assertOk()->assertJsonPath('data.status', 'open')->assertJsonPath('data.reopen_reason', 'Salah validasi');
    $this->postJson("/api/v1/attendances/{$this->att->id}/decide", ['decision' => 'invalid', 'note' => 'koreksi'])->assertOk();
    $this->postJson('/api/v1/period-recap/reopen', ['month' => $this->month, 'reason' => 'x'])->assertStatus(409);
    PayrollPeriod::query()->update(['status' => PayrollPeriodStatus::Approved]);
    $this->postJson('/api/v1/period-recap/reopen', ['month' => $this->month, 'reason' => 'Terlambat'])->assertStatus(409)->assertJsonPath('code', 'PERIOD_APPROVED');
    expect(AuditLog::query()->whereIn('action', ['payroll_period.closed', 'payroll_period.reopened'])->count())->toBe(2);
});

it('halaman periode menampilkan rekap, penghalang, dan aksi tutup/buka kembali', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($h)->get("/admin/periode-rekap?month={$this->month}")->assertOk()->assertSee($this->world['tutor']->name)->assertSee('Tutup periode')->assertSee('Belum diputuskan');
    $this->travelTo($this->endOfMonth->addDay()->setTime(8, 0));
    $this->withHeaders($h)->post('/admin/periode-rekap/tutup', ['month' => $this->month])->assertRedirect();
    $this->withHeaders($h)->get("/admin/periode-rekap?month={$this->month}")->assertOk()->assertSee('Buka kembali periode');
    $this->withHeaders($h)->post('/admin/periode-rekap/buka-kembali', ['month' => $this->month, 'reason' => 'Perbaikan'])->assertRedirect();
    expect(PayrollPeriod::query()->first()->status)->toBe(PayrollPeriodStatus::Open);
});
