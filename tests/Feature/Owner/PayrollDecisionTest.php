<?php

use App\Domain\Payroll\PayrollCalculation;
use App\Domain\Payroll\PayrollObjections;
use App\Domain\Payroll\PayrollPayments;
use App\Domain\Payroll\PayrollSubmission;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\DistanceSource;
use App\Enums\ObjectionStatus;
use App\Enums\ObjectionSubject;
use App\Enums\PaymentMethod;
use App\Enums\PayrollPeriodStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\Meeting;
use App\Models\PayrollAdjustment;
use App\Models\PayrollObjection;
use App\Models\PayrollPayment;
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

function ownerApprovedSlip($t): PayrollSlip
{
    ($t->dist)(12.0);
    ($t->close)();
    $t->postJson('/api/v1/payroll/calculate', ['month' => $t->month])->assertOk();
    $t->postJson('/api/v1/payroll/submit', ['month' => $t->month])->assertOk();
    PayrollSubmission::decide(PayrollPeriod::query()->first(), 'approved');

    return PayrollSlip::query()->firstOrFail();
}

function ownerObjection($t, ObjectionSubject $s = ObjectionSubject::Distance): PayrollObjection
{
    return PayrollObjections::submit(ownerApprovedSlip($t), $s, 'Jarak rumah saya lebih jauh', 'foto peta');
}

function ownerPage($t): void
{
    $t->owner = User::factory()->create(['role' => Role::Owner]);
    $t->actingAs($t->owner, 'web')->withHeader('Accept', 'text/html');
}

it('AC-07.1 Owner melihat daftar, ringkasan, rincian tentor sampai presensi, dan pemberitahuan memuat tautan', function () {
    ($this->dist)(12.0);
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $owner = User::factory()->create(['role' => Role::Owner]);
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    expect($owner->notifications()->first()->data['action_url'])->toBe('/owner/honorarium/'.$this->month);
    ownerPage($this);
    $this->get('/owner/honorarium')->assertOk()->assertSee('1 periode menunggu keputusan');
    $this->get("/owner/honorarium/{$this->month}")->assertOk()->assertSee($this->world['tutor']->name)->assertSee('Setujui semua');
    $this->get("/owner/honorarium/{$this->month}/tentor/{$this->world['tutor']->id}")->assertOk()->assertSee('Uang Transportasi')->assertSee('Sah');
    $this->get("/owner/honorarium/{$this->month}/tentor/{$this->world['tutor2']->id}")->assertNotFound();
});

it('AC-07.2/07.5 Owner menyetujui sehingga slip terbit; menolak wajib beralasan dan mengembalikan ke Admin', function () {
    ($this->dist)(12.0);
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    ownerPage($this);
    $this->post("/owner/honorarium/{$this->month}/tolak", ['reason' => ''])->assertSessionHasErrors('reason');
    $this->post("/owner/honorarium/{$this->month}/tolak", ['reason' => 'Bonus keliru'])->assertRedirect();
    expect(PayrollPeriod::query()->first()->status)->toBe(PayrollPeriodStatus::Rejected)->and(PayrollSlip::query()->count())->toBe(0);
    $this->actingAs($this->admin, 'web');
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    ownerPage($this);
    $this->post("/owner/honorarium/{$this->month}/setujui")->assertRedirect();
    expect(PayrollPeriod::query()->first()->status)->toBe(PayrollPeriodStatus::Approved)->and(PayrollSlip::query()->count())->toBe(1);
    $this->post("/owner/honorarium/{$this->month}/setujui")->assertSessionHasErrors();
    $this->get("/owner/honorarium/{$this->month}")->assertOk()->assertSee('Slip sudah diterbitkan')->assertDontSee('Setujui semua');
});

it('AC-07.7 pengingat terkirim satu kali setelah batas hari', function () {
    ($this->dist)(12.0);
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $owner = User::factory()->create(['role' => Role::Owner]);
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    (new PolicyParameterSeeder)->run(['owner_approval_reminder_days']);
    expect(PayrollSubmission::sendReminders())->toBe(0);
    $this->travel(3)->days();
    expect(PayrollSubmission::sendReminders())->toBe(1)->and(PayrollSubmission::sendReminders())->toBe(0)->and($owner->notifications()->count())->toBe(2);
});

it('AC-08.1/08.2 Owner meninjau usulan lalu menyetujui dengan alasan; tentor dan Admin diberi tahu', function () {
    $o = ownerObjection($this);
    $this->world['tutor']->forceFill(['user_id' => User::factory()->create(['role' => Role::Tentor])->id])->save();
    $this->world['tutor']->refresh();
    $this->postJson("/api/v1/payroll-objections/{$o->id}/respond", ['decision' => 'accept', 'note' => 'Jarak terbukti', 'amount' => 5000])->assertOk();
    ownerPage($this);
    $this->get('/owner/penyesuaian')->assertOk()->assertSee($this->world['tutor']->name)->assertSee('1 usulan menunggu');
    $this->get("/owner/penyesuaian/{$o->id}")->assertOk()->assertSee('Jarak rumah saya lebih jauh')->assertSee('foto peta')->assertSee('Jarak terbukti')->assertSee('Rp5.000');
    $this->post("/owner/penyesuaian/{$o->id}/putuskan", ['decision' => 'approve', 'note' => ''])->assertSessionHasErrors('note');
    $before = $this->world['tutor']->user->notifications()->count();
    $this->post("/owner/penyesuaian/{$o->id}/putuskan", ['decision' => 'approve', 'note' => 'Setuju'])->assertRedirect();
    expect($o->fresh()->status)->toBe(ObjectionStatus::Settled)->and(PayrollAdjustment::query()->count())->toBe(1)->and($this->world['tutor']->user->notifications()->count())->toBe($before + 1);
    $this->post("/owner/penyesuaian/{$o->id}/putuskan", ['decision' => 'reject', 'note' => 'lagi'])->assertSessionHasErrors();
    $this->get('/owner/penyesuaian?status=decided')->assertOk()->assertSee($this->world['tutor']->name);
});

it('AC-08.2 usulan yang ditolak Owner tidak membuat penyesuaian', function () {
    $o = ownerObjection($this);
    $this->postJson("/api/v1/payroll-objections/{$o->id}/respond", ['decision' => 'accept', 'note' => 'ok', 'amount' => 5000])->assertOk();
    ownerPage($this);
    $this->post("/owner/penyesuaian/{$o->id}/putuskan", ['decision' => 'reject', 'note' => 'Tidak cukup bukti'])->assertRedirect();
    expect($o->fresh()->status)->toBe(ObjectionStatus::OwnerRejected)->and(PayrollAdjustment::query()->count())->toBe(0);
    $this->get("/owner/penyesuaian/{$o->id}")->assertOk()->assertSee('Tidak cukup bukti');
});

it('AC-13 Owner memantau pembayaran hanya baca', function () {
    ownerApprovedSlip($this);
    PayrollPayments::record(PayrollPeriod::query()->first(), $this->world['tutor'], today()->toDateString(), 10000, PaymentMethod::Cash, null, null);
    ownerPage($this);
    $this->get("/owner/pembayaran?month={$this->month}")->assertOk()->assertSee($this->world['tutor']->name)->assertSee('Rp10.000')->assertSee('Dibayar Sebagian');
    $this->get('/owner/pembayaran?month=2020-01')->assertOk()->assertSee('Belum ada honorarium');
    $this->post('/owner/pembayaran')->assertStatus(405);
});

it('halaman Owner honorarium menolak Admin dan Tentor', function (Role $role) {
    actingAsRole($role);
    $this->withHeader('Accept', 'text/html');
    foreach (['/owner/honorarium', '/owner/penyesuaian', '/owner/pembayaran'] as $u) {
        $this->get($u)->assertForbidden();
    }
})->with([Role::Admin, Role::Tentor]);

it('AC-07.3 Owner menyetujui sebagian tentor: slip hanya untuk mereka, sisanya tetap menunggu', function () {
    ($this->dist)(12.0);
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $this->postJson('/api/v1/payroll/submit', ['month' => $this->month])->assertOk();
    ownerPage($this);
    $rows = PayrollCalculation::summary(PayrollPeriod::query()->first())['rows'];
    $first = $rows->first()['tutor_id'];
    $this->post("/owner/honorarium/{$this->month}/setujui-tentor", [])->assertSessionHasErrors('tutor_ids');
    $this->post("/owner/honorarium/{$this->month}/setujui-tentor", ['tutor_ids' => [$first]])->assertRedirect();
    $status = PayrollPeriod::query()->first()->status;
    expect(PayrollSlip::query()->where('is_current', true)->pluck('tutor_id')->all())->toBe([$first]);
    expect($status)->toBe($rows->count() > 1 ? PayrollPeriodStatus::PartiallyApproved : PayrollPeriodStatus::Approved);
    if ($rows->count() > 1) {
        $this->post("/owner/honorarium/{$this->month}/setujui")->assertRedirect();
        expect(PayrollPeriod::query()->first()->status)->toBe(PayrollPeriodStatus::Approved)->and(PayrollSlip::query()->where('is_current', true)->count())->toBe($rows->count());
    }
});

it('AC-07.6 batalkan persetujuan menarik slip; ditolak bila sudah ada pembayaran', function () {
    ownerApprovedSlip($this);
    $period = PayrollPeriod::query()->first();
    $tutor = $this->world['tutor'];
    ownerPage($this);
    $this->post("/owner/honorarium/{$this->month}/tentor/{$tutor->id}/batalkan", ['reason' => ''])->assertSessionHasErrors('reason');
    PayrollPayments::record($period, $tutor, today()->toDateString(), 10000, PaymentMethod::Cash, null, null);
    $this->post("/owner/honorarium/{$this->month}/tentor/{$tutor->id}/batalkan", ['reason' => 'Salah hitung'])->assertSessionHasErrors();
    expect(PayrollSlip::query()->where('is_current', true)->count())->toBe(1);
    PayrollPayment::query()->update(['voided_at' => now(), 'void_reason' => 'x']);
    $this->post("/owner/honorarium/{$this->month}/tentor/{$tutor->id}/batalkan", ['reason' => 'Salah hitung'])->assertRedirect();
    expect(PayrollSlip::query()->where('is_current', true)->count())->toBe(0)->and(PayrollSlip::query()->whereNotNull('withdrawn_at')->count())->toBe(1)
        ->and(PayrollPeriod::query()->first()->status)->toBe(PayrollPeriodStatus::AwaitingApproval);
});
