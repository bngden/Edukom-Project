<?php

use App\Domain\Honorarium\HonorComponents;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\DistanceSource;
use App\Enums\PayrollPeriodStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\HonorComponent;
use App\Models\Meeting;
use App\Models\PayrollLine;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\TutorSchoolDistance;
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

it('hanya admin yang dapat menghitung honorarium', function (Role $role, int $status) {
    actingAsRole($role);
    $this->getJson("/api/v1/payroll?month={$this->month}")->assertStatus($status);
    $this->getJson("/api/v1/payroll/tutors/{$this->world['tutor']->id}?month={$this->month}")->assertStatus($status);
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertStatus($status === 200 ? 409 : $status);
    $this->postJson('/api/v1/payroll/adjustments', ['month' => $this->month, 'tutor_id' => $this->world['tutor']->id, 'amount' => 1, 'reason' => 'x'])->assertStatus($status === 200 ? 409 : $status);
    $this->postJson('/api/v1/payroll/distance', ['month' => $this->month, 'tutor_id' => $this->world['tutor']->id, 'school_id' => $this->m->school_id, 'km' => 5, 'reason' => 'x'])->assertStatus($status === 200 ? 409 : $status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('menolak perhitungan sebelum periode ditutup', function () {
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertStatus(409)->assertJsonPath('code', 'PERIOD_NOT_CLOSED');
});

it('menghitung hanya sesi Sah dengan komponen, jarak, dan tarif pada tanggal sesi', function () {
    ($this->dist)(12.0);
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk()->assertJsonPath('data.calculation_count', 1);
    $rows = collect($this->getJson("/api/v1/payroll?month={$this->month}")->assertOk()->json('data'));
    expect($rows->pluck('tutor_id')->all())->toBe([$this->world['tutor']->id]);
    $r = $rows->first();
    // 10.000 kehadiran + 10.000 mengajar + 15.000 transport (>10 km); bonus hanya bila administrasi Lengkap
    expect($r['components']['attendance']['amount'])->toBe(10000)->and($r['components']['teaching']['amount'])->toBe(10000)->and($r['components']['transport']['amount'])->toBe(15000)
        ->and($r['total'])->toBe(35000)->and($r['missing_distance'])->toBe(0);
});

it('uang transportasi memakai tingkat jarak dan tarif yang berlaku pada tanggal sesi', function () {
    ($this->dist)(8.0);
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    expect($this->getJson("/api/v1/payroll?month={$this->month}")->json('data.0.components.transport.amount'))->toBe(10000);
    // Perubahan tarif sesudah tanggal sesi tidak mengubah periode ini.
    HonorComponents::addRate(HonorComponent::query()->where('code', 'teaching')->first(), 99000, $this->m->date->endOfMonth()->addDays(5)->toDateString());
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk()->assertJsonPath('data.calculation_count', 2);
    expect($this->getJson("/api/v1/payroll?month={$this->month}")->json('data.0.components.teaching.amount'))->toBe(10000);
});

it('jarak belum tersedia ditandai dan diisi Admin dengan alasan, lalu dihitung ulang', function () {
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $res = $this->getJson("/api/v1/payroll?month={$this->month}")->assertJsonPath('meta.missing_distance', 1)->assertJsonPath('meta.can_finalize', false);
    expect($res->json('data.0.warnings'))->toBeArray();
    $body = ['month' => $this->month, 'tutor_id' => $this->world['tutor']->id, 'school_id' => $this->m->school_id, 'km' => 4.5];
    $this->postJson('/api/v1/payroll/distance', $body + ['reason' => ''])->assertStatus(422);
    $this->postJson('/api/v1/payroll/distance', $body + ['reason' => 'Dihitung dari peta'])->assertOk();
    $this->getJson("/api/v1/payroll?month={$this->month}")->assertJsonPath('meta.missing_distance', 0)->assertJsonPath('meta.can_finalize', true)->assertJsonPath('meta.calculation_count', 2);
});

it('penyesuaian wajib alasan, tidak boleh nol, tidak boleh membuat total negatif, dan dipertahankan saat hitung ulang', function () {
    ($this->dist)(12.0);
    ($this->close)();
    $b = ['month' => $this->month, 'tutor_id' => $this->world['tutor']->id];
    $this->postJson('/api/v1/payroll/adjustments', $b + ['amount' => 1000, 'reason' => 'x'])->assertStatus(409)->assertJsonPath('code', 'PAYROLL_NOT_CALCULATED');
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $this->postJson('/api/v1/payroll/adjustments', $b + ['amount' => 5000, 'reason' => ''])->assertStatus(422);
    $this->postJson('/api/v1/payroll/adjustments', $b + ['amount' => 0, 'reason' => 'nol'])->assertStatus(422);
    $this->postJson('/api/v1/payroll/adjustments', $b + ['amount' => -35001, 'reason' => 'terlalu besar'])->assertStatus(422);
    $this->postJson('/api/v1/payroll/adjustments', $b + ['amount' => 5000, 'reason' => 'Insentif'])->assertCreated();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $r = $this->getJson("/api/v1/payroll/tutors/{$this->world['tutor']->id}?month={$this->month}")->assertOk()->json('data');
    expect($r['total'])->toBe(40000)->and($r['adjustments'])->toHaveCount(1)->and(collect($r['lines'])->pluck('amount')->sum())->toBe(35000);
    expect(AuditLog::query()->whereIn('action', ['payroll.calculated', 'payroll.recalculated', 'payroll.adjusted'])->count())->toBe(3);
});

it('rincian menelusuri sesi, sekolah, jarak, dan besaran', function () {
    ($this->dist)(12.0);
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $line = collect($this->getJson("/api/v1/payroll/tutors/{$this->world['tutor']->id}?month={$this->month}")->json('data.lines'))->firstWhere('component', 'Uang Transportasi');
    expect($line['meeting_id'])->toBe($this->m->id)->and($line['distance_km'])->toBe('12.0')->and($line['school'])->not->toBeNull()->and($line['amount'])->toBe(15000);
});

it('peringatan untuk selisih besar dari periode sebelumnya', function () {
    ($this->dist)(12.0);
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    $period = PayrollPeriod::query()->firstOrFail();
    $prev = PayrollPeriod::query()->create(['year' => $period->starts_on->subMonth()->year, 'month' => $period->starts_on->subMonth()->month, 'starts_on' => $period->starts_on->subMonthNoOverflow()->startOfMonth()->toDateString(),
        'ends_on' => $period->starts_on->subMonthNoOverflow()->endOfMonth()->toDateString(), 'status' => PayrollPeriodStatus::Closed]);
    $run = PayrollRun::query()->create(['payroll_period_id' => $prev->id, 'calculated_at' => now()]);
    PayrollLine::query()->create(['payroll_run_id' => $run->id, 'tutor_id' => $this->world['tutor']->id, 'honor_component_id' => HonorComponent::query()->first()->id, 'component_code' => 'x', 'component_name' => 'x',
        'basis' => 'per_valid_session', 'work_date' => $prev->starts_on->toDateString(), 'amount' => 100000]);
    expect(implode(' ', $this->getJson("/api/v1/payroll?month={$this->month}")->json('data.0.warnings')))->toContain('periode sebelumnya');
});

it('perhitungan ditolak setelah diajukan kepada Owner', function () {
    ($this->dist)(12.0);
    ($this->close)();
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertOk();
    PayrollRun::query()->update(['submitted_at' => now()]);
    $this->postJson('/api/v1/payroll/calculate', ['month' => $this->month])->assertStatus(409)->assertJsonPath('code', 'PAYROLL_SUBMITTED');
});

it('halaman honorarium menampilkan ringkasan dan rincian', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    ($this->dist)(12.0);
    ($this->close)();
    $this->withHeaders($h)->get("/admin/honorarium?month={$this->month}")->assertOk()->assertSee('Hitung honorarium');
    $this->withHeaders($h)->post('/admin/honorarium/hitung', ['month' => $this->month])->assertRedirect();
    $this->withHeaders($h)->get("/admin/honorarium?month={$this->month}")->assertOk()->assertSee($this->world['tutor']->name)->assertSee('Rp35.000');
    $this->withHeaders($h)->get("/admin/honorarium/tentor/{$this->world['tutor']->id}?month={$this->month}")->assertOk()->assertSee('Uang Transportasi');
    $this->withHeaders($h)->post('/admin/honorarium/penyesuaian', ['month' => $this->month, 'tutor_id' => $this->world['tutor']->id, 'amount' => 1000, 'reason' => 'Uji'])->assertRedirect();
});
