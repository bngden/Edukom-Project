<?php

use App\Domain\Replacement\NoSubstitute;
use App\Enums\MeetingStatus;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\ReplacementCase;
use App\Models\Tutor;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'admin_leave_decision_minutes', 'retroactive_leave_correction_days', 'escalation_deadline']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meeting = Meeting::query()->orderBy('date')->first();
    $this->case = ReplacementCase::query()->create(['meeting_id' => $this->meeting->id, 'original_tutor_id' => $this->world['tutor']->id, 'cause' => ReplacementCause::TutorInactive, 'status' => ReplacementStatus::NeedsFollowUp]);
});

it('hanya admin yang dapat meneruskan kasus', function (Role $role, int $status) {
    actingAsRole($role);
    $this->postJson("/api/v1/replacement-cases/{$this->case->id}/escalate", ['note' => 'Sudah dihubungi'])->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('meneruskan lebih awal wajib dengan catatan koordinasi dan memberi tahu Owner', function () {
    $this->postJson("/api/v1/replacement-cases/{$this->case->id}/escalate", ['note' => ''])->assertStatus(422);
    $r = $this->postJson("/api/v1/replacement-cases/{$this->case->id}/escalate", ['note' => 'Tidak ada tentor tersedia'])->assertOk()->assertJsonPath('data.status', 'escalated');
    expect($this->case->fresh()->escalation_note)->toBe('Tidak ada tentor tersedia')->and($this->case->fresh()->escalated_auto)->toBeFalse();
    $this->postJson("/api/v1/replacement-cases/{$this->case->id}/escalate", ['note' => 'lagi'])->assertStatus(409)->assertJsonPath('code', 'CASE_STATE_CONFLICT');
});

it('eskalasi otomatis setelah melewati batas eskalasi dan tidak sebelumnya', function () {
    expect(NoSubstitute::escalationDeadline($this->case))->not->toBeNull();
    expect(NoSubstitute::autoEscalate())->toBe(0)->and($this->case->fresh()->status)->toBe(ReplacementStatus::NeedsFollowUp);
    $this->travelTo(NoSubstitute::escalationDeadline($this->case)->addMinute());
    expect(NoSubstitute::autoEscalate())->toBe(1);
    $c = $this->case->fresh();
    expect($c->status)->toBe(ReplacementStatus::Escalated)->and($c->escalated_auto)->toBeTrue();
    expect(NoSubstitute::autoEscalate())->toBe(0);
});

it('kasus menunggu pengganti tanpa calon layak menjadi Perlu Tindak Lanjut', function () {
    $this->case->forceFill(['status' => ReplacementStatus::WaitingSubstitute])->save();
    expect(NoSubstitute::flagWithoutCandidates())->toBe(0);
    foreach (Tutor::query()->where('id', '!=', $this->world['tutor']->id)->get() as $t) {
        $this->postJson("/api/v1/tutors/{$t->id}/status", ['status' => 'inactive', 'effective_from' => '2026-11-26', 'reason_code' => 'resign'])->assertCreated();
    }
    $this->case->forceFill(['status' => ReplacementStatus::WaitingSubstitute])->save();
    expect(NoSubstitute::flagWithoutCandidates())->toBeGreaterThanOrEqual(1)->and($this->case->fresh()->status)->toBe(ReplacementStatus::NeedsFollowUp);
});

it('mencatat keputusan Owner: penjadwalan ulang mengubah jadwal dan menutup kasus', function () {
    $this->postJson("/api/v1/replacement-cases/{$this->case->id}/apply-decision", [])->assertStatus(409)->assertJsonPath('code', 'CASE_STATE_CONFLICT');
    NoSubstitute::escalate($this->case, 'koordinasi');
    $this->postJson("/api/v1/replacement-cases/{$this->case->id}/apply-decision", [])->assertStatus(409)->assertJsonPath('code', 'OWNER_DECISION_REQUIRED');
    NoSubstitute::recordOwnerDecision($this->case, 'reschedule', 'Pindah pekan depan');
    $this->postJson("/api/v1/replacement-cases/{$this->case->id}/apply-decision", [])->assertStatus(422);
    $new = $this->meeting->date->addDay();
    $this->postJson("/api/v1/replacement-cases/{$this->case->id}/apply-decision", ['date' => $new->toDateString(), 'starts_at' => '09:00'])->assertOk()->assertJsonPath('data.status', 'rescheduled');
    expect($this->meeting->fresh()->date->toDateString())->toBe($new->toDateString());
});

it('mencatat keputusan Owner: pembatalan membatalkan Pertemuan dan wajib hasil koordinasi', function () {
    NoSubstitute::escalate($this->case, 'koordinasi');
    NoSubstitute::recordOwnerDecision($this->case, 'cancel', 'Tidak ada tentor');
    $this->postJson("/api/v1/replacement-cases/{$this->case->id}/apply-decision", ['reason' => 'Tidak ada tentor'])->assertStatus(422);
    $this->postJson("/api/v1/replacement-cases/{$this->case->id}/apply-decision", ['coordination_result' => 'Sekolah setuju'])->assertOk()->assertJsonPath('data.status', 'cancelled');
    expect($this->meeting->fresh()->status)->toBe(MeetingStatus::Cancelled);
});

it('keputusan Owner hanya untuk kasus yang dieskalasi dan berisi pilihan sah', function () {
    expect(fn () => NoSubstitute::recordOwnerDecision($this->case, 'cancel'))->toThrow(ApiException::class);
    NoSubstitute::escalate($this->case, 'x');
    expect(fn () => NoSubstitute::recordOwnerDecision($this->case, 'abaikan'))->toThrow(ApiException::class);
});

it('halaman tanpa pengganti hanya untuk admin dan menampilkan kasus', function (Role $role, int $status) {
    actingAsRole($role);
    $r = $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/admin/tanpa-pengganti')->assertStatus($status);
    if ($status === 200) {
        $r->assertSee($this->world['tutor']->name)->assertSee('Teruskan kepada Owner')->assertSee('Batas eskalasi');
    }
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('formulir web meneruskan kasus', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->post("/admin/tanpa-pengganti/{$this->case->id}/teruskan", ['note' => 'ok'])->assertRedirect();
    expect($this->case->fresh()->status)->toBe(ReplacementStatus::Escalated);
});
