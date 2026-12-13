<?php

use App\Domain\Replacement\Replacements;
use App\Domain\Replacement\SubstituteRequests;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\ReplacementKind;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\LeaveRejectionReason;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use Database\Seeders\PolicyParameterSeeder;

function tt33As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'planned_leave_deadline', 'admin_service_hours', 'evidence_file_rule', 'admin_leave_decision_minutes', 'substitute_response_hours']);
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->tutor = $this->world['tutor'];
    $this->user = tutorAccount($this->tutor);
    $this->cand = $this->world['tutor2'];
    $this->candUser = tutorAccount($this->cand);
    $this->third = Tutor::factory()->create(['name' => 'Candra Wijaya']);
    $this->thirdUser = tutorAccount($this->third);
    $mine = MeetingTutor::query()->where('tutor_id', $this->tutor->id)->where('is_valid_assignment', true)->pluck('meeting_id');
    $this->m1 = Meeting::query()->whereIn('id', $mine)->orderBy('date')->orderBy('starts_at')->first();
    $this->reason = LeaveRejectionReason::query()->create(['name' => 'Tidak bisa', 'is_active' => true, 'sort_order' => 1]);
    tt33As($this->user);
    $this->leave = $this->postJson('/api/v1/tentor/leave-requests', ['meeting_ids' => [$this->m1->id], 'reason' => 'Keperluan', 'reason_type' => 'other'])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/tentor/leave-requests/{$this->leave}/substitute-requests", ['candidate_tutor_id' => $this->cand->id])->assertCreated();
    $this->item = SubstituteRequestItem::query()->firstOrFail();
    $this->iu = "/api/v1/tentor/substitute-requests/items/{$this->item->id}";
    tt33As($this->candUser);
});

it('AC-TN-12.1: daftar permintaan memuat sekolah, kelompok, tanggal, jam, dan perkiraan transport; notifikasi memuat sekolah dan jam', function () {
    $d = $this->getJson('/api/v1/tentor/substitute-requests')->assertOk()->json('data.0');
    expect($d)->toHaveKeys(['school', 'group', 'date', 'time', 'transport_estimate', 'expires_at', 'can_respond'])->and($d['can_respond'])->toBeTrue();
    $note = $this->candUser->notifications()->first();
    $json = json_encode($note->data, JSON_UNESCAPED_SLASHES);
    expect($json)->toContain($this->world['school']->name)->and($json)->toContain($this->m1->date->format('d/m/Y'));
});

it('AC-TN-12.2: terima meneruskan ke Admin; tolak wajib alasan baku', function () {
    $this->postJson($this->iu.'/respond', ['accept' => false])->assertStatus(422);
    $this->postJson($this->iu.'/respond', ['accept' => true])->assertOk()->assertJsonPath('data.status', 'accepted');
    $case = ReplacementCase::query()->first();
    expect($case->status)->toBe(ReplacementStatus::WaitingAdmin)->and($case->candidate_tutor_id)->toBe($this->cand->id);
});

it('AC-TN-12.2: tolak dengan alasan; kasus Perlu Tindak Lanjut', function () {
    $this->postJson($this->iu.'/respond', ['accept' => false, 'rejection_reason_id' => $this->reason->id])->assertOk()->assertJsonPath('data.status', 'declined');
    expect(ReplacementCase::query()->first()->status)->toBe(ReplacementStatus::NeedsFollowUp);
});

it('AC-TN-12.2: kedaluwarsa setelah batas respons', function () {
    $this->travelTo(now()->addDays(3));
    $this->getJson('/api/v1/tentor/substitute-requests')->assertJsonPath('data.0.status', 'expired')->assertJsonPath('data.0.can_respond', false);
    $this->postJson($this->iu.'/respond', ['accept' => true])->assertStatus(409)->assertJsonPath('code', 'REQUEST_CLOSED');
    SubstituteRequests::expireOverdue();
    expect($this->item->refresh()->status->value)->toBe('expired');
});

it('AC-TN-12.3: permintaan bentrok, hanya yang pertama diterima berlaku', function () {
    $clone = $this->m1->replicate();
    $clone->schedule_row_id = null;
    $clone->save();
    MeetingTutor::query()->create(['meeting_id' => $clone->id, 'tutor_id' => $this->tutor->id, 'is_valid_assignment' => true]);
    tt33As($this->user);
    $l2 = $this->postJson('/api/v1/tentor/leave-requests', ['meeting_ids' => [$clone->id], 'reason' => 'Lagi', 'reason_type' => 'other'])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/tentor/leave-requests/{$l2}/substitute-requests", ['candidate_tutor_id' => $this->cand->id])->assertCreated();
    $second = SubstituteRequestItem::query()->orderByDesc('id')->first();
    tt33As($this->candUser);
    $this->postJson($this->iu.'/respond', ['accept' => true])->assertOk();
    expect($second->refresh()->status->value)->toBe('declined')->and($second->replacementCase->refresh()->status)->toBe(ReplacementStatus::NeedsFollowUp);
    $this->postJson("/api/v1/tentor/substitute-requests/items/{$second->id}/respond", ['accept' => true])->assertStatus(409);
});

it('AC-TN-12.4: batalkan kesediaan sebelum disahkan; kasus dicarikan lagi dan pemohon diberi tahu', function () {
    $this->postJson($this->iu.'/respond', ['accept' => true])->assertOk();
    $this->postJson($this->iu.'/withdraw')->assertOk()->assertJsonPath('data.status', 'cancelled');
    $case = ReplacementCase::query()->first();
    expect($case->status)->toBe(ReplacementStatus::WaitingSubstitute)->and($case->candidate_tutor_id)->toBeNull()->and($this->item->refresh()->withdrawn_at)->not->toBeNull()
        ->and($this->user->notifications()->count())->toBeGreaterThan(0);
});

it('AC-TN-12.4: pembatalan setelah disahkan ditolak', function () {
    $this->postJson($this->iu.'/respond', ['accept' => true])->assertOk();
    actingAsRole(Role::Admin);
    Replacements::approveMany([ReplacementCase::query()->first()->id], ReplacementKind::Temporary);
    expect(ReplacementCase::query()->first()->status)->toBe(ReplacementStatus::Approved);
    tt33As($this->candUser);
    $this->postJson($this->iu.'/withdraw')->assertStatus(409)->assertJsonPath('code', 'WITHDRAW_NOT_ALLOWED');
});

it('AC-TN-12.5: setelah disahkan, Pertemuan tampil pada jadwal Tentor Pengganti', function () {
    $this->postJson($this->iu.'/respond', ['accept' => true])->assertOk();
    expect(CurrentTutor::meetings($this->cand)->whereKey($this->m1->id)->exists())->toBeFalse();
    actingAsRole(Role::Admin);
    Replacements::approveMany([ReplacementCase::query()->first()->id], ReplacementKind::Temporary);
    expect(CurrentTutor::meetings($this->cand)->whereKey($this->m1->id)->exists())->toBeTrue()
        ->and(CurrentTutor::meetings($this->tutor)->whereKey($this->m1->id)->exists())->toBeFalse();
});

it('matriks akses: tentor lain 404, peran lain 403, tamu 401', function () {
    $calls = fn () => [$this->postJson($this->iu.'/respond', ['accept' => true]), $this->postJson($this->iu.'/withdraw')];
    tt33As($this->thirdUser);
    foreach ($calls() as $r) {
        $r->assertNotFound();
    }
    expect($this->getJson('/api/v1/tentor/substitute-requests')->json('data'))->toBe([]);
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    foreach ([...$calls(), $this->getJson('/api/v1/tentor/substitute-requests')] as $r) {
        $r->assertForbidden();
    }
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    foreach ([...$calls(), $this->getJson('/api/v1/tentor/substitute-requests')] as $r) {
        $r->assertUnauthorized();
    }
});

it('halaman /tentor/permintaan-pengganti', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($h)->get('/tentor/permintaan-pengganti')->assertOk()->assertSee('Permintaan menjadi pengganti')->assertSee($this->world['school']->name);
    tt33As($this->thirdUser);
    $this->withHeaders($h)->get('/tentor/permintaan-pengganti')->assertOk()->assertSee('Belum ada permintaan');
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->withHeaders($h)->get('/tentor/permintaan-pengganti')->assertForbidden();
});
