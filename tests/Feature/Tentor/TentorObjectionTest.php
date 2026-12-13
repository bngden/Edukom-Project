<?php

use App\Domain\Payroll\PayrollObjections;
use App\Domain\Payroll\PayrollPayments;
use App\Domain\Payroll\PayrollSubmission;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\DistanceSource;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Meeting;
use App\Models\PayrollObjection;
use App\Models\PayrollPeriod;
use App\Models\PayrollSlip;
use App\Models\Tutor;
use App\Models\TutorSchoolDistance;
use Database\Seeders\HonorComponentSeeder;
use Database\Seeders\PolicyParameterSeeder;

function tt52As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes', 'absent_marking_time', 'unusual_honorarium_threshold_percent', 'inactive_tutor_access_days']);
    (new HonorComponentSeeder)->run();
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $m = Meeting::query()->orderBy('date')->first();
    $month = $m->date->format('Y-m');
    $start = Replacements::startsAt($m);
    Attendance::query()->create(['meeting_id' => $m->id, 'tutor_id' => $this->world['tutor']->id, 'check_in_at' => $start, 'check_out_at' => $start->addHour(), 'status' => AttendanceStatus::Valid]);
    $this->world['tutor']->update(['bank_name' => 'BCA', 'bank_account_number' => '1234567890', 'bank_account_holder' => 'Tentor Satu']);
    TutorSchoolDistance::query()->updateOrCreate(['tutor_id' => $this->world['tutor']->id, 'school_id' => $m->school_id], ['km' => 12.0, 'source' => DistanceSource::Manual, 'determined_on' => today()->toDateString()]);
    $this->travelTo($m->date->endOfMonth()->addDay()->setTime(8, 0));
    $this->postJson('/api/v1/period-recap/close', ['month' => $month])->assertOk();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $month])->assertOk();
    $this->postJson('/api/v1/payroll/submit', ['month' => $month])->assertOk();
    $this->period = PayrollPeriod::query()->first();
    PayrollSubmission::decide($this->period, 'approved');
    $this->slip = PayrollSlip::query()->where('tutor_id', $this->world['tutor']->id)->firstOrFail();
    $this->user = tutorAccount($this->world['tutor']);
    $this->other = tutorAccount(Tutor::factory()->create(['name' => 'Candra Wijaya']));
    tt52As($this->user);
});

it('AC-TN-16.1: sanggahan diajukan atas slip dan diterima Admin', function () {
    $url = "/api/v1/tentor/payroll-slips/{$this->slip->id}/objections";
    $this->postJson($url, ['subject' => 'rate'])->assertStatus(422);
    $this->postJson($url, ['subject' => 'rate', 'reason' => 'Tarif tidak sesuai', 'evidence_note' => 'Foto kontrak'])->assertCreated()->assertJsonPath('data.status', 'pending');
    $this->postJson($url, ['subject' => 'rate', 'reason' => 'lagi'])->assertStatus(409)->assertJsonPath('code', 'OBJECTION_OPEN');
    expect(PayrollObjection::query()->count())->toBe(1);
    $d = $this->getJson("/api/v1/tentor/payroll-slips/{$this->slip->id}")->assertOk()->json('data');
    expect($d['objections'])->toHaveCount(1)->and($d['can_object'])->toBeFalse();
});

it('AC-TN-16.1: sanggahan atas honorarium yang sudah dibayar diterima', function () {
    PayrollPayments::record($this->period, $this->world['tutor'], today()->toDateString(), (int) $this->slip->total, PaymentMethod::Cash);
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/objections", ['subject' => 'sessions', 'reason' => 'Satu sesi belum dihitung'])->assertCreated();
});

it('AC-TN-16.1: lewat batas waktu ditolak', function () {
    $this->travelTo($this->slip->issued_at->addDays(15));
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/objections", ['subject' => 'rate', 'reason' => 'Terlambat'])->assertStatus(409)->assertJsonPath('code', 'OBJECTION_DEADLINE_PASSED');
    expect(PayrollObjection::query()->count())->toBe(0);
});

it('AC-TN-16.2: tarik sanggahan dan lengkapi informasi', function () {
    $o = $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/objections", ['subject' => 'distance', 'reason' => 'Jarak keliru'])->json('data');
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/info", ['info' => 'x'])->assertStatus(409);
    PayrollObjections::respond(PayrollObjection::query()->findOrFail($o['id']), 'request_info', 'Mohon lampirkan peta');
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/info", [])->assertStatus(422);
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/info", ['info' => 'Peta terlampir'])->assertOk()->assertJsonPath('data.status', 'pending');
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/withdraw")->assertOk()->assertJsonPath('data.status', 'withdrawn');
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/withdraw")->assertStatus(409);
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/objections", ['subject' => 'distance', 'reason' => 'Ajukan ulang'])->assertCreated();
    expect($this->getJson('/api/v1/tentor/objections')->json('data'))->toHaveCount(2);
});

it('AC-TN-16.2: sanggahan yang sudah diputuskan tidak dapat ditarik', function () {
    $o = $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/objections", ['subject' => 'bonus', 'reason' => 'Bonus'])->json('data');
    PayrollObjections::respond(PayrollObjection::query()->findOrFail($o['id']), 'reject', 'Sesuai aturan');
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/withdraw")->assertStatus(409);
    $row = $this->getJson('/api/v1/tentor/objections')->json('data.0');
    expect($row['admin_note'])->toBe('Sesuai aturan')->and($row['can_withdraw'])->toBeFalse();
});

it('matriks akses: tentor lain 404, peran lain 403, tamu 401', function () {
    $o = $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/objections", ['subject' => 'rate', 'reason' => 'x'])->json('data');
    $body = ['subject' => 'rate', 'reason' => 'x'];
    tt52As($this->other);
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/objections", $body)->assertNotFound();
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/withdraw")->assertNotFound();
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/info", ['info' => 'x'])->assertNotFound();
    expect($this->getJson('/api/v1/tentor/objections')->assertOk()->json('data'))->toBe([]);
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->getJson('/api/v1/tentor/objections')->assertForbidden();
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/objections", $body)->assertForbidden();
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/withdraw")->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->getJson('/api/v1/tentor/objections')->assertUnauthorized();
    $this->postJson("/api/v1/tentor/objections/{$o['id']}/withdraw")->assertUnauthorized();
});

it('halaman slip menampilkan form sanggahan', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get("/tentor/honorarium/{$this->slip->id}")->assertOk()->assertSee('Kirim sanggahan');
});
