<?php

use App\Domain\Payroll\PayrollSlips;
use App\Domain\Payroll\PayrollSubmission;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\DistanceSource;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\Meeting;
use App\Models\PayrollPeriod;
use App\Models\PayrollSlip;
use App\Models\TutorSchoolDistance;
use App\Models\User;
use Database\Seeders\HonorComponentSeeder;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes', 'absent_marking_time', 'unusual_honorarium_threshold_percent']);
    (new HonorComponentSeeder)->run();
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->m = Meeting::query()->orderBy('date')->first();
    $this->month = $this->m->date->format('Y-m');
    $start = Replacements::startsAt($this->m);
    $this->att = Attendance::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor']->id, 'check_in_at' => $start, 'check_out_at' => $start->addHour(), 'status' => AttendanceStatus::Valid]);
    Attendance::query()->create(['meeting_id' => $this->m->id, 'tutor_id' => $this->world['tutor2']->id, 'check_in_at' => $start, 'check_out_at' => $start->addHour(), 'status' => AttendanceStatus::Invalid]);
    $this->close = function () {
        $this->travelTo($this->m->date->endOfMonth()->addDay()->setTime(8, 0));
        Attendance::query()->whereIn('status', [AttendanceStatus::Pending, AttendanceStatus::NeedsClarification])->update(['status' => AttendanceStatus::Valid]);
        $this->postJson('/api/v1/period-recap/close', ['month' => $this->month])->assertOk();
    };
    $this->dist = fn (float $km) => TutorSchoolDistance::query()->updateOrCreate(['tutor_id' => $this->world['tutor']->id, 'school_id' => $this->m->school_id], ['km' => $km, 'source' => DistanceSource::Manual, 'determined_on' => today()->toDateString()]);
});

it('hanya admin yang dapat mengajukan, menarik, dan melihat slip', function (Role $role, int $status) {
    actingAsRole($role);
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertStatus($status === 200 ? 409 : $status);
    $this->postJson('/api/v1/payroll/withdraw', ['month' => $this->month])->assertStatus($status === 200 ? 409 : $status);
    $this->getJson("/api/v1/payroll/slips?month={$this->month}")->assertStatus($status);
    $this->getJson("/api/v1/payroll/tutors/{$this->world['tutor']->id}/slips?month={$this->month}")->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

function readyToSubmit($t): void
{
    ($t->dist)(12.0);
    ($t->close)();
    $t->postJson('/api/v1/payroll/calculate', ['month' => $t->month])->assertOk();
}

it('pengajuan ditolak bila belum dihitung atau jarak belum lengkap, dan memberi notifikasi Owner', function () {
    ($this->close)();
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertStatus(409)->assertJsonPath('code', 'PAYROLL_NOT_CALCULATED');
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertStatus(409)->assertJsonPath('code', 'PAYROLL_MISSING_DISTANCE');
    ($this->dist)(12.0);
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $owner = User::factory()->create(['role' => Role::Owner]);
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk()->assertJsonPath('data.status', 'awaiting_approval');
    expect($owner->notifications()->where('type', 'like', '%')->count())->toBe(1);
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertStatus(409);
    $this->postJson('/api/v1/period-recap/reopen', ['month' => $this->month, 'reason' => 'x'])->assertStatus(409)->assertJsonPath('code', 'PERIOD_APPROVED');
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertStatus(409)->assertJsonPath('code', 'PERIOD_STATE_CONFLICT');
});

it('pengajuan dapat ditarik sebelum diputuskan lalu diperbaiki dan diajukan lagi', function () {
    readyToSubmit($this);
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    $this->postJson('/api/v1/payroll/withdraw', ['month' => $this->month])->assertOk()->assertJsonPath('data.status', 'closed');
    $this->postJson('/api/v1/payroll/adjustments', ['month' => $this->month, 'tutor_id' => $this->world['tutor']->id, 'amount' => 1000, 'reason' => 'Perbaikan'])->assertCreated();
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    PayrollSubmission::decide(PayrollPeriod::query()->first(), 'approved');
    $this->postJson('/api/v1/payroll/withdraw', ['month' => $this->month])->assertStatus(409)->assertJsonPath('code', 'PAYROLL_NOT_PENDING');
});

it('honorarium yang ditolak kembali kepada Admin dengan alasan dan dapat diperbaiki', function () {
    readyToSubmit($this);
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    expect(fn () => PayrollSubmission::decide(PayrollPeriod::query()->first(), 'rejected', ''))->toThrow(ApiException::class);
    PayrollSubmission::decide(PayrollPeriod::query()->first(), 'rejected', 'Nominal bonus salah');
    $this->getJson("/api/v1/payroll/slips?month={$this->month}")->assertJsonPath('meta.rejection_reason', 'Nominal bonus salah')->assertJsonPath('meta.period.status', 'rejected');
    $this->postJson('/api/v1/payroll/adjustments', ['month' => $this->month, 'tutor_id' => $this->world['tutor']->id, 'amount' => -1000, 'reason' => 'Koreksi bonus'])->assertCreated();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk()->assertJsonPath('data.status', 'awaiting_approval');
});

it('persetujuan menerbitkan slip dengan keterangan Belum Dibuka dan dapat diunduh', function () {
    readyToSubmit($this);
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    PayrollSubmission::decide(PayrollPeriod::query()->first(), 'approved');
    $r = $this->getJson("/api/v1/payroll/slips?month={$this->month}")->assertOk();
    expect($r->json('data'))->toHaveCount(1)->and($r->json('data.0.version'))->toBe(1)->and($r->json('data.0.total'))->toBe(35000)->and($r->json('data.0.opened_label'))->toBe('Belum Dibuka')->and($r->json('data.0.content.lines'))->not->toBeEmpty();
    $slip = PayrollSlip::query()->first();
    $slip->forceFill(['opened_at' => now()])->save();
    $this->getJson("/api/v1/payroll/slips?month={$this->month}")->assertJsonPath('data.0.opened_label', 'Sudah Dibuka');
    $csv = $this->get("/api/v1/payroll/slips/{$slip->id}/download")->assertOk()->streamedContent();
    expect($csv)->toContain('Slip Honorarium')->toContain($this->world['tutor']->name)->toContain('Uang Transportasi');
});

it('revisi slip menandai revisi dan menyimpan versi sebelumnya', function () {
    readyToSubmit($this);
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    $p = PayrollPeriod::query()->first();
    PayrollSubmission::decide($p, 'approved');
    expect(fn () => PayrollSlips::revise($p, $this->world['tutor'], 5000, ' '))->toThrow(ApiException::class);
    PayrollSlips::revise($p, $this->world['tutor'], 5000, 'Sanggahan diterima');
    $cur = $this->getJson("/api/v1/payroll/slips?month={$this->month}")->json('data.0');
    expect($cur['version'])->toBe(2)->and($cur['is_revision'])->toBeTrue()->and($cur['total'])->toBe(40000);
    $h = $this->getJson("/api/v1/payroll/tutors/{$this->world['tutor']->id}/slips?month={$this->month}")->json('data');
    expect($h)->toHaveCount(2)->and($h[1]['version'])->toBe(1)->and($h[1]['total'])->toBe(35000)->and($h[1]['is_current'])->toBeFalse();
});

it('halaman honorarium menyediakan ajukan, tarik, dan slip', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    readyToSubmit($this);
    $this->withHeaders($h)->get("/admin/honorarium?month={$this->month}")->assertOk()->assertSee('Ajukan kepada Owner');
    $this->withHeaders($h)->post('/admin/honorarium/ajukan', ['month' => $this->month])->assertRedirect();
    $this->withHeaders($h)->get("/admin/honorarium?month={$this->month}")->assertOk()->assertSee('Tarik pengajuan');
    PayrollSubmission::decide(PayrollPeriod::query()->first(), 'approved');
    $this->withHeaders($h)->get("/admin/honorarium?month={$this->month}")->assertOk()->assertSee('Lihat slip tentor');
    $this->withHeaders($h)->get("/admin/honorarium/slip?month={$this->month}")->assertOk()->assertSee('Belum Dibuka')->assertSee($this->world['tutor']->name);
});
