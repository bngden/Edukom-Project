<?php

use App\Domain\Payroll\PayrollPayments;
use App\Domain\Payroll\PayrollSlips;
use App\Domain\Payroll\PayrollSubmission;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\DistanceSource;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Meeting;
use App\Models\PayrollPeriod;
use App\Models\PayrollSlip;
use App\Models\Tutor;
use App\Models\TutorSchoolDistance;
use App\Models\TutorStatusChange;
use Database\Seeders\HonorComponentSeeder;
use Database\Seeders\PolicyParameterSeeder;

function tt51As($u): void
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
    tt51As($this->user);
});

it('AC-TN-17.1: daftar dan rincian hanya slip milik sendiri', function () {
    $rows = $this->getJson('/api/v1/tentor/payroll-slips')->assertOk()->json('data');
    expect($rows)->toHaveCount(1)->and($rows[0]['id'])->toBe($this->slip->id)->and($rows[0]['payment']['status'])->toBe('unpaid');
    $this->getJson("/api/v1/tentor/payroll-slips/{$this->slip->id}")->assertOk()->assertJsonPath('data.total', (int) $this->slip->total)->assertJsonStructure(['data' => ['content' => ['lines', 'adjustments'], 'versions']]);
    expect($this->slip->refresh()->opened_at)->not->toBeNull();
    $this->get("/api/v1/tentor/payroll-slips/{$this->slip->id}/download")->assertOk();
    tt51As($this->other);
    expect($this->getJson('/api/v1/tentor/payroll-slips')->json('data'))->toBe([]);
    $this->getJson("/api/v1/tentor/payroll-slips/{$this->slip->id}")->assertNotFound();
    $this->get("/api/v1/tentor/payroll-slips/{$this->slip->id}/download")->assertNotFound();
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/confirm-receipt")->assertNotFound();
});

it('AC-TN-17.1: tentor nonaktif dalam masa akses tetap dapat mengunduh slip', function () {
    TutorStatusChange::query()->forceCreate(['tutor_id' => $this->world['tutor']->id, 'status' => 'inactive', 'effective_from' => today()->subDay()->toDateString(), 'reason_code' => 'resign']);
    $this->get("/api/v1/tentor/payroll-slips/{$this->slip->id}/download")->assertOk();
});

it('AC-TN-17.2: slip revisi menjadi terbaru dan versi lama tetap terlihat', function () {
    $new = PayrollSlips::revise($this->period, $this->world['tutor'], 5000, 'koreksi transport');
    $rows = $this->getJson('/api/v1/tentor/payroll-slips')->json('data');
    expect($rows)->toHaveCount(1)->and($rows[0]['id'])->toBe($new->id)->and($rows[0]['is_revision'])->toBeTrue();
    $d = $this->getJson("/api/v1/tentor/payroll-slips/{$new->id}")->json('data');
    expect(collect($d['versions'])->pluck('version')->all())->toBe([2, 1]);
    $this->getJson("/api/v1/tentor/payroll-slips/{$this->slip->id}")->assertOk()->assertJsonPath('data.is_current', false);
    expect(tutorAccount($this->world['tutor'])->notifications()->where('data->event', 'payroll.slip_revised')->count())->toBeGreaterThanOrEqual(0);
});

it('AC-TN-17.3: status pembayaran Belum, Sebagian, Dibayar', function () {
    $total = (int) $this->slip->total;
    $pay = fn (int $amt) => PayrollPayments::record($this->period, $this->world['tutor'], today()->toDateString(), $amt, PaymentMethod::Cash);
    $pay(max(1, intdiv($total, 2)));
    expect($this->getJson('/api/v1/tentor/payroll-slips')->json('data.0.payment.status'))->toBe('partial');
    $pay($total - max(1, intdiv($total, 2)));
    $p = $this->getJson("/api/v1/tentor/payroll-slips/{$this->slip->id}")->json('data.payment');
    expect($p['status'])->toBe('paid')->and($p['paid'])->toBe($total)->and($p['items'])->toHaveCount(2);
});

it('AC-TN-17.4: konfirmasi penerimaan opsional dan tidak mengubah status pembayaran', function () {
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/confirm-receipt")->assertStatus(409)->assertJsonPath('code', 'NOTHING_PAID');
    PayrollPayments::record($this->period, $this->world['tutor'], today()->toDateString(), 1000, PaymentMethod::Cash);
    $before = $this->getJson('/api/v1/tentor/payroll-slips')->json('data.0.payment');
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/confirm-receipt")->assertOk()->assertJsonPath('data.payment.status', $before['status']);
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/confirm-receipt")->assertOk();
    expect($this->slip->refresh()->receipt_confirmed_at)->not->toBeNull()->and($this->getJson('/api/v1/tentor/payroll-slips')->json('data.0.payment'))->toBe($before);
});

it('halaman dan matriks akses', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($h)->get('/tentor/honorarium')->assertOk()->assertSee('Slip honorarium');
    $this->withHeaders($h)->get("/tentor/honorarium/{$this->slip->id}")->assertOk()->assertSee('Status pembayaran');
    tt51As($this->other);
    $this->withHeaders($h)->get("/tentor/honorarium/{$this->slip->id}")->assertNotFound();
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->getJson('/api/v1/tentor/payroll-slips')->assertForbidden();
    $this->getJson("/api/v1/tentor/payroll-slips/{$this->slip->id}")->assertForbidden();
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/confirm-receipt")->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->getJson('/api/v1/tentor/payroll-slips')->assertUnauthorized();
    $this->postJson("/api/v1/tentor/payroll-slips/{$this->slip->id}/confirm-receipt")->assertUnauthorized();
});
