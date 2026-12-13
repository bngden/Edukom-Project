<?php

use App\Domain\Versioning\VersionTimeline;
use App\Enums\LeaveKind;
use App\Enums\LeaveStatus;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\PolicyParameter;
use App\Models\PolicyParameterVersion;
use App\Models\ReplacementCase;
use Database\Seeders\PolicyParameterSeeder;

function setParameter(string $key, int $value): void
{
    $p = PolicyParameter::query()->where('key', $key)->firstOrFail();
    $v = new PolicyParameterVersion(['policy_parameter_id' => $p->id, 'value' => $value, 'effective_from' => config('edukom.policy_base_date')]);
    VersionTimeline::add($v->setRelation('parameter', $p), 'Uji');
}

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meetings = Meeting::query()->orderBy('date')->get();
    $leave = LeaveRequest::query()->create(['tutor_id' => $this->world['tutor']->id, 'kind' => LeaveKind::Planned, 'reason' => 'Sakit', 'status' => LeaveStatus::Approved, 'submitted_at' => now()]);
    foreach ($this->meetings->take(2) as $i => $m) {
        ReplacementCase::query()->create(['meeting_id' => $m->id, 'original_tutor_id' => $this->world['tutor']->id, 'leave_request_id' => $leave->id, 'cause' => ReplacementCause::Leave,
            'status' => ReplacementStatus::Approved, 'candidate_tutor_id' => $this->world['tutor2']->id]);
    }
    ReplacementCase::query()->create(['meeting_id' => $this->meetings[2]->id, 'original_tutor_id' => $this->world['tutor']->id, 'cause' => ReplacementCause::TutorInactive, 'status' => ReplacementStatus::NeedsFollowUp]);
});

it('hanya admin yang dapat melihat dan mengekspor rekap', function (Role $role, int $status) {
    actingAsRole($role);
    $this->getJson('/api/v1/leave-recap')->assertStatus($status);
    $this->get('/api/v1/leave-recap/export')->assertStatus($status);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/admin/rekap-izin')->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('menghitung izin satu kali, sesi digantikan, dan sesi menggantikan per tentor', function () {
    $rows = collect($this->getJson('/api/v1/leave-recap')->assertOk()->json('data'))->keyBy('tutor_id');
    $a = $rows[$this->world['tutor']->id];
    $b = $rows[$this->world['tutor2']->id];
    expect($a['leaves'])->toBe(1)->and($a['replaced_sessions'])->toBe(2)->and($a['replacing_sessions'])->toBe(0);
    expect($b['leaves'])->toBe(0)->and($b['replacing_sessions'])->toBe(2);
});

it('menyaring berdasarkan periode, tentor, dan status', function () {
    $d = $this->meetings[0]->date->toDateString();
    $r = $this->getJson("/api/v1/leave-recap?from={$d}&to={$d}")->assertOk()->json('data');
    expect(collect($r)->firstWhere('tutor_id', $this->world['tutor']->id)['replaced_sessions'])->toBe(1);
    expect($this->getJson('/api/v1/leave-recap?tutor_id='.$this->world['tutor2']->id)->json('data'))->toHaveCount(1);
    expect($this->getJson('/api/v1/leave-recap?status=needs_follow_up')->json('data.0.replaced_sessions'))->toBe(0);
    $this->getJson('/api/v1/leave-recap?from=2030-01-01&to=2030-01-02')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/leave-recap?status=ngawur')->assertStatus(422);
});

it('memberi penanda hanya pada tentor yang melampaui ambang', function () {
    (new PolicyParameterSeeder)->run(['leave_frequency_threshold']);
    setParameter('leave_frequency_threshold', 0);
    $row = collect($this->getJson('/api/v1/leave-recap')->json('data'))->firstWhere('tutor_id', $this->world['tutor']->id);
    expect($row['over_threshold'])->toBeTrue();
    expect(collect($this->getJson('/api/v1/leave-recap')->json('data'))->firstWhere('tutor_id', $this->world['tutor2']->id)['over_threshold'])->toBeFalse();
});

it('mengekspor CSV berjudul, memuat penyaring, pengekspor, waktu, dan tercatat di audit', function () {
    $r = $this->get('/api/v1/leave-recap/export?tutor_id='.$this->world['tutor']->id)->assertOk();
    $csv = $r->streamedContent();
    expect($csv)->toContain('Rekap Izin dan Penggantian')->toContain('Diekspor oleh')->toContain($this->admin->name)->toContain('Waktu ekspor')->toContain($this->world['tutor']->name);
    expect(AuditLog::query()->where('action', 'leave_recap.exported')->count())->toBe(1);
});

it('menolak ekspor yang melebihi batas ekspor', function () {
    (new PolicyParameterSeeder)->run(['export_row_limit']);
    setParameter('export_row_limit', 1);
    $this->getJson('/api/v1/leave-recap/export')->assertStatus(409)->assertJsonPath('code', 'EXPORT_TOO_LARGE');
});

it('halaman rekap menampilkan angka per tentor', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/admin/rekap-izin')->assertOk()->assertSee($this->world['tutor']->name)->assertSee('Sesi digantikan')->assertSee('belum dikonfigurasi');
});
