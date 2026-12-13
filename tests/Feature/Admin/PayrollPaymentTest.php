<?php

use App\Domain\Payroll\PayrollPayments;
use App\Domain\Payroll\PayrollSubmission;
use App\Domain\Payroll\PeriodRecap;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\DistanceSource;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Meeting;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use App\Models\PayrollSlip;
use App\Models\TutorSchoolDistance;
use Database\Seeders\HonorComponentSeeder;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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

function approvedFor($t): PayrollSlip
{
    $t->world['tutor']->update(['bank_name' => 'BCA', 'bank_account_number' => '1234567890', 'bank_account_holder' => 'Tentor Satu']);
    ($t->dist)(12.0);
    ($t->close)();
    $t->postJson('/api/v1/payroll/calculate', ['month' => $t->month])->assertOk();
    $t->postJson('/api/v1/payroll/submit', ['month' => $t->month])->assertOk();
    PayrollSubmission::decide(PayrollPeriod::query()->first(), 'approved');

    return PayrollSlip::query()->where('tutor_id', $t->world['tutor']->id)->firstOrFail();
}

function payBody($t, array $o = []): array
{
    return array_replace(['month' => $t->month, 'tutor_id' => $t->world['tutor']->id, 'paid_on' => today()->toDateString(), 'method' => 'transfer'], $o);
}

it('hanya admin yang dapat melihat dan mencatat pembayaran', function (Role $role, int $status) {
    actingAsRole($role);
    $this->getJson("/api/v1/payroll-payments?month={$this->month}")->assertStatus($status);
    $this->getJson("/api/v1/payroll-payments/export?month={$this->month}")->assertStatus($status);
    $this->postJson('/api/v1/payroll-payments', payBody($this))->assertStatus($status === 200 ? 409 : $status);
    $this->postJson('/api/v1/payroll-payments/bulk', ['month' => $this->month, 'paid_on' => today()->toDateString(), 'items' => [['tutor_id' => $this->world['tutor']->id]]])->assertStatus($status === 200 ? 409 : $status);
    $this->postJson('/api/v1/payroll-payments/plan', ['month' => $this->month, 'planned_pay_on' => '2026-12-10'])->assertStatus($status === 200 ? 409 : $status);
    $pay = PayrollPayment::query()->create(['payroll_period_id' => PeriodRecap::forMonth(2026, 11)->id, 'tutor_id' => $this->world['tutor']->id, 'paid_on' => '2026-11-25', 'amount' => 1, 'method' => 'cash']);
    $this->postJson("/api/v1/payroll-payments/{$pay->id}/void", ['reason' => 'x'])->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('pembayaran hanya untuk honorarium yang disetujui Owner', function () {
    $this->postJson('/api/v1/payroll-payments', payBody($this))->assertStatus(409)->assertJsonPath('code', 'PAYROLL_NOT_APPROVED');
    approvedFor($this);
    $this->postJson('/api/v1/payroll-payments', payBody($this, ['tutor_id' => $this->world['tutor2']->id]))->assertStatus(409)->assertJsonPath('code', 'NO_APPROVED_AMOUNT');
    $this->postJson('/api/v1/payroll-payments', payBody($this))->assertCreated();
});

it('status Belum Dibayar, Dibayar Sebagian, Dibayar dengan beberapa catatan dan batas nilai disetujui', function () {
    $slip = approvedFor($this);
    $total = (int) $slip->total;
    $row = fn () => collect($this->getJson("/api/v1/payroll-payments?month={$this->month}")->assertOk()->json('data'))->firstWhere('tutor_id', $this->world['tutor']->id);
    expect($row()['status'])->toBe('unpaid')->and($row()['approved'])->toBe($total);
    $this->postJson('/api/v1/payroll-payments', payBody($this, ['amount' => 1000, 'method' => 'cash']))->assertCreated()->assertJsonPath('data.bank', null);
    expect($row()['status'])->toBe('partial')->and($row()['paid'])->toBe(1000);
    $this->postJson('/api/v1/payroll-payments', payBody($this, ['amount' => $total]))->assertStatus(409)->assertJsonPath('code', 'PAYMENT_EXCEEDS_APPROVED');
    $this->postJson('/api/v1/payroll-payments', payBody($this))->assertCreated()->assertJsonPath('data.amount', $total - 1000);
    expect($row()['status'])->toBe('paid')->and($row()['remaining'])->toBe(0);
    $this->postJson('/api/v1/payroll-payments', payBody($this, ['amount' => 1]))->assertStatus(409);
    $this->getJson("/api/v1/payroll-payments?month={$this->month}")->assertJsonCount(2, 'payments');
    $this->postJson('/api/v1/payroll-payments', payBody($this, ['paid_on' => today()->addDay()->toDateString()]))->assertStatus(422);
});

it('transfer memakai rekening profil tentor dan ditolak bila rekening belum lengkap', function () {
    approvedFor($this);
    $r = $this->postJson('/api/v1/payroll-payments', payBody($this, ['amount' => 500]))->assertCreated()->json('data.bank');
    expect($r)->toBe(['name' => 'BCA', 'number' => '1234567890', 'holder' => 'Tentor Satu']);
    $this->world['tutor']->update(['bank_account_number' => null]);
    $this->postJson('/api/v1/payroll-payments', payBody($this))->assertStatus(409)->assertJsonPath('code', 'BANK_ACCOUNT_MISSING');
    $this->postJson('/api/v1/payroll-payments', payBody($this, ['method' => 'cash']))->assertCreated();
});

it('bukti pembayaran dapat diunggah dan jenis berkas dibatasi', function () {
    Storage::fake('local');
    approvedFor($this);
    $this->postJson('/api/v1/payroll-payments', payBody($this, ['amount' => 100, 'proof' => UploadedFile::fake()->create('x.exe', 10)]))->assertStatus(422);
    $r = $this->postJson('/api/v1/payroll-payments', payBody($this, ['amount' => 100, 'proof' => UploadedFile::fake()->image('bukti.png'), 'proof_note' => 'Struk BCA']))->assertCreated()->assertJsonPath('data.has_proof', true)->assertJsonPath('data.proof_note', 'Struk BCA');
    Storage::disk('local')->assertExists(PayrollPayment::query()->find($r->json('data.id'))->proof_path);
});

it('transfer massal untuk banyak tentor bersifat semua atau tidak sama sekali', function () {
    approvedFor($this);
    $t2 = $this->world['tutor2'];
    $t2->update(['bank_name' => 'BNI', 'bank_account_number' => '999', 'bank_account_holder' => 'Dua']);
    $slip2 = PayrollSlip::query()->create(['payroll_period_id' => PayrollPeriod::query()->first()->id, 'tutor_id' => $t2->id, 'version' => 1, 'is_current' => true, 'is_revision' => false, 'total' => 7000, 'content' => [], 'issued_at' => now()]);
    $url = '/api/v1/payroll-payments/bulk';
    $b = ['month' => $this->month, 'paid_on' => today()->toDateString()];
    $this->postJson($url, $b + ['items' => []])->assertStatus(422);
    $t2->update(['bank_account_number' => null]);
    $this->postJson($url, $b + ['items' => [['tutor_id' => $this->world['tutor']->id], ['tutor_id' => $t2->id]]])->assertStatus(409)->assertJsonPath('code', 'BANK_ACCOUNT_MISSING');
    expect(PayrollPayment::query()->count())->toBe(0);
    $t2->update(['bank_account_number' => '999']);
    $r = $this->postJson($url, $b + ['items' => [['tutor_id' => $this->world['tutor']->id], ['tutor_id' => $t2->id, 'amount' => 2000]]])->assertCreated()->assertJsonCount(2, 'data')->json('data');
    expect($r[0]['batch_ref'])->toBe($r[1]['batch_ref'])->and($r[1]['amount'])->toBe(2000)->and($slip2->total)->toBe(7000)->and(PayrollPayment::query()->count())->toBe(2);
});

it('honorarium melewati tanggal rencana dan belum lunas ditandai Tertunda', function () {
    approvedFor($this);
    $u = "/api/v1/payroll-payments?month={$this->month}";
    $st = fn () => collect($this->getJson($u)->json('data'))->firstWhere('tutor_id', $this->world['tutor']->id)['status'];
    $this->postJson('/api/v1/payroll-payments/plan', ['month' => $this->month, 'planned_pay_on' => today()->addDays(3)->toDateString()])->assertOk();
    expect($st())->toBe('unpaid');
    $this->travelTo(today()->addDays(4)->setTime(9, 0));
    expect($st())->toBe('delayed');
    $this->postJson('/api/v1/payroll-payments', payBody($this, ['amount' => 100]))->assertCreated();
    expect($st())->toBe('delayed');
    $this->postJson('/api/v1/payroll-payments', payBody($this))->assertCreated();
    expect($st())->toBe('paid');
});

it('kesalahan dibetulkan dengan pembatalan beralasan tanpa menghapus catatan', function () {
    $slip = approvedFor($this);
    $id = $this->postJson('/api/v1/payroll-payments', payBody($this))->assertCreated()->json('data.id');
    $this->postJson("/api/v1/payroll-payments/{$id}/void", ['reason' => ''])->assertStatus(422);
    $this->postJson("/api/v1/payroll-payments/{$id}/void", ['reason' => 'Salah nominal'])->assertOk()->assertJsonPath('data.voided', true)->assertJsonPath('data.void_reason', 'Salah nominal');
    $this->postJson("/api/v1/payroll-payments/{$id}/void", ['reason' => 'lagi'])->assertStatus(409)->assertJsonPath('code', 'PAYMENT_ALREADY_VOIDED');
    expect(PayrollPayment::query()->count())->toBe(1)->and(PayrollPayments::paidAmount(PayrollPeriod::query()->first(), $this->world['tutor']->id))->toBe(0);
    $this->postJson('/api/v1/payroll-payments', payBody($this))->assertCreated()->assertJsonPath('data.amount', (int) $slip->total);
    expect(AuditLog::query()->where('action', 'payroll_payment.voided')->count())->toBe(1);
});

it('data pembayaran dapat diekspor dan halaman pembayaran berfungsi', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($h)->get("/admin/pembayaran?month={$this->month}")->assertOk()->assertSee('Belum ada honorarium yang disetujui');
    approvedFor($this);
    $this->postJson('/api/v1/payroll-payments', payBody($this, ['amount' => 2500, 'proof_note' => 'bukti-1']))->assertCreated();
    $csv = $this->get("/api/v1/payroll-payments/export?month={$this->month}")->assertOk()->streamedContent();
    expect($csv)->toContain('Nominal')->toContain('2500')->toContain('bukti-1')->toContain('1234567890');
    $this->withHeaders($h)->get("/admin/pembayaran?month={$this->month}")->assertOk()->assertSee('Dibayar Sebagian')->assertSee('BCA 1234567890');
    $this->withHeaders($h)->post('/admin/pembayaran', payBody($this, ['method' => 'cash']))->assertRedirect();
    $this->withHeaders($h)->get("/admin/pembayaran?month={$this->month}")->assertSee('Dibayar')->assertSee('Batalkan');
    $id = PayrollPayment::query()->first()->id;
    $this->withHeaders($h)->post("/admin/pembayaran/{$id}/batalkan", ['month' => $this->month, 'reason' => 'Keliru'])->assertRedirect();
    expect(PayrollPayment::query()->find($id)->voided_at)->not->toBeNull();
});
