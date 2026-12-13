<?php

use App\Domain\Payroll\PayrollObjections;
use App\Domain\Payroll\PayrollSubmission;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\DistanceSource;
use App\Enums\ObjectionStatus;
use App\Enums\ObjectionSubject;
use App\Enums\PayrollPeriodStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Meeting;
use App\Models\PayrollAdjustment;
use App\Models\PayrollObjection;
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

function approvedSlip($t): PayrollSlip
{
    ($t->dist)(12.0);
    ($t->close)();
    $t->postJson('/api/v1/payroll/calculate', ['month' => $t->month])->assertOk();
    $t->postJson('/api/v1/payroll/submit', ['month' => $t->month])->assertOk();
    PayrollSubmission::decide(PayrollPeriod::query()->first(), 'approved');

    return PayrollSlip::query()->firstOrFail();
}

function objection($t, ObjectionSubject $s = ObjectionSubject::Distance): PayrollObjection
{
    return PayrollObjections::submit(approvedSlip($t), $s, 'Jarak rumah saya lebih jauh', 'foto peta');
}

it('hanya admin yang dapat melihat dan menanggapi sanggahan', function (Role $role, int $status) {
    $o = objection($this);
    actingAsRole($role);
    $this->getJson('/api/v1/payroll-objections')->assertStatus($status);
    $this->getJson("/api/v1/payroll-objections/{$o->id}")->assertStatus($status);
    $this->postJson("/api/v1/payroll-objections/{$o->id}/respond", ['decision' => 'reject', 'note' => 'x'])->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('sanggahan baru memberi notifikasi Admin dengan batas tanggapan hari kerja', function () {
    $other = User::factory()->create(['role' => Role::Admin]);
    $o = objection($this);
    expect($other->notifications()->count())->toBeGreaterThan(0)->and($o->due_at->isWeekend())->toBeFalse()->and($o->status)->toBe(ObjectionStatus::Pending);
    $r = $this->getJson('/api/v1/payroll-objections')->assertOk()->json('data.0');
    expect($r['subject_label'])->toBe('Jarak')->and($r['reason'])->toContain('lebih jauh')->and($r['evidence_note'])->toBe('foto peta')->and($r['overdue'])->toBeFalse();
    $this->travelTo($o->due_at->addDay());
    $this->getJson('/api/v1/payroll-objections?overdue=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.overdue', true);
});

it('sanggahan ditolak setelah batas hari atau bila slip bukan versi terbaru atau masih ada yang diproses', function () {
    $slip = approvedSlip($this);
    PayrollObjections::submit($slip, ObjectionSubject::Rate, 'Besaran salah');
    expect(fn () => PayrollObjections::submit($slip, ObjectionSubject::Rate, 'lagi'))->toThrow(ApiException::class);
    PayrollObjection::query()->update(['status' => ObjectionStatus::Rejected]);
    $this->travelTo($slip->issued_at->addDays(15));
    try {
        PayrollObjections::submit($slip, ObjectionSubject::Rate, 'terlambat');
        $this->fail('seharusnya ditolak');
    } catch (ApiException $e) {
        expect($e->errorCode)->toBe('OBJECTION_DEADLINE_PASSED');
    }
});

it('Admin meminta informasi tambahan, tentor melengkapi, lalu menolak dengan catatan', function () {
    $o = objection($this);
    $u = "/api/v1/payroll-objections/{$o->id}/respond";
    $this->postJson($u, ['decision' => 'request_info', 'note' => ''])->assertStatus(422);
    $this->postJson($u, ['decision' => 'sembarang', 'note' => 'x'])->assertStatus(422);
    $this->postJson($u, ['decision' => 'request_info', 'note' => 'Mohon lampirkan alamat'])->assertOk()->assertJsonPath('data.status', 'info_requested');
    PayrollObjections::provideInfo($o->fresh(), 'Alamat terlampir');
    $this->getJson("/api/v1/payroll-objections/{$o->id}")->assertJsonPath('data.status', 'pending')->assertJsonPath('data.extra_info', 'Alamat terlampir')->assertJsonPath('data.slip.version', 1);
    $this->postJson($u, ['decision' => 'reject', 'note' => 'Jarak sudah sesuai'])->assertOk()->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.decision_note', 'Jarak sudah sesuai');
    $this->postJson($u, ['decision' => 'reject', 'note' => 'lagi'])->assertStatus(409)->assertJsonPath('code', 'OBJECTION_STATE_CONFLICT');
});

it('sanggahan diterima menjadi usulan ke Owner pada periode berjalan tanpa membuka periode yang disetujui', function () {
    $o = objection($this);
    $u = "/api/v1/payroll-objections/{$o->id}/respond";
    $this->postJson($u, ['decision' => 'accept', 'note' => 'Valid'])->assertStatus(422);
    $this->postJson($u, ['decision' => 'accept', 'note' => 'Valid', 'amount' => 0])->assertStatus(422);
    $owner = User::factory()->create(['role' => Role::Owner]);
    $r = $this->postJson($u, ['decision' => 'accept', 'note' => 'Jarak terbukti', 'amount' => 5000])->assertOk()->assertJsonPath('data.status', 'proposed')->assertJsonPath('data.proposed_amount', 5000)->json('data');
    expect($owner->notifications()->count())->toBe(1)->and($r['target_period'])->not->toBe($r['period']);
    $approved = PayrollPeriod::query()->where('status', PayrollPeriodStatus::Approved)->first();
    expect($approved->status)->toBe(PayrollPeriodStatus::Approved)->and(PayrollAdjustment::query()->count())->toBe(0);
    PayrollObjections::ownerDecide($o->fresh(), true, 'Setuju');
    $adj = PayrollAdjustment::query()->firstOrFail();
    expect($adj->amount)->toBe(5000)->and($adj->payroll_period_id)->not->toBe($approved->id)->and($o->fresh()->status)->toBe(ObjectionStatus::Settled)->and($approved->fresh()->status)->toBe(PayrollPeriodStatus::Approved);
    expect(AuditLog::query()->where('action', 'like', 'payroll_objection.%')->count())->toBe(2);
});

it('usulan yang ditolak Owner tidak membuat penyesuaian', function () {
    $o = objection($this);
    $this->postJson("/api/v1/payroll-objections/{$o->id}/respond", ['decision' => 'accept', 'note' => 'ok', 'amount' => 3000])->assertOk();
    PayrollObjections::ownerDecide($o->fresh(), false, 'Tidak setuju');
    expect(PayrollAdjustment::query()->count())->toBe(0)->and($o->fresh()->status)->toBe(ObjectionStatus::OwnerRejected);
});

it('halaman sanggahan menampilkan antrean, rincian, dan formulir tanggapan', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $o = objection($this);
    $this->withHeaders($h)->get('/admin/sanggahan')->assertOk()->assertSee($this->world['tutor']->name)->assertSee('Menunggu Tanggapan');
    $this->withHeaders($h)->get("/admin/sanggahan/{$o->id}")->assertOk()->assertSee('Simpan tanggapan')->assertSee('Jarak rumah saya lebih jauh');
    $this->withHeaders($h)->post("/admin/sanggahan/{$o->id}/tanggapi", ['decision' => 'reject', 'note' => 'Tidak sesuai'])->assertRedirect();
    expect($o->fresh()->status)->toBe(ObjectionStatus::Rejected);
    $this->withHeaders($h)->get('/admin/sanggahan?status=rejected')->assertOk()->assertSee('Ditolak');
});
