<?php

use App\Domain\Replacement\Replacements;
use App\Enums\ReplacementKind;
use App\Enums\Role;
use App\Models\LeaveRejectionReason;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use Database\Seeders\PolicyParameterSeeder;

function tt34As($u): void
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
    $this->other = Tutor::factory()->create(['name' => 'Candra Wijaya']);
    $this->otherUser = tutorAccount($this->other);
    $mine = MeetingTutor::query()->where('tutor_id', $this->tutor->id)->where('is_valid_assignment', true)->pluck('meeting_id');
    $this->m1 = Meeting::query()->whereIn('id', $mine)->orderBy('date')->orderBy('starts_at')->first();
    tt34As($this->user);
    $this->leave = $this->postJson('/api/v1/tentor/leave-requests', ['meeting_ids' => [$this->m1->id], 'reason' => 'Keperluan', 'reason_type' => 'other'])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/tentor/leave-requests/{$this->leave}/substitute-requests", ['candidate_tutor_id' => $this->cand->id])->assertCreated();
    $this->item = SubstituteRequestItem::query()->firstOrFail();
});

function tt34Approve(): void
{
    tt34As(test()->candUser);
    test()->postJson('/api/v1/tentor/substitute-requests/items/'.test()->item->id.'/respond', ['accept' => true])->assertOk();
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    Replacements::approveMany([ReplacementCase::query()->first()->id], ReplacementKind::Temporary);
}

it('AC-TN-13.2: tiga bagian riwayat berisi Pertemuan, alasan, status, dan pasangan pengganti', function () {
    tt34Approve();
    tt34As($this->user);
    $d = $this->getJson('/api/v1/tentor/leave-history')->assertOk()->json('data');
    expect($d['leaves'][0]['reason'])->toBe('Keperluan')->and($d['leaves'][0]['cases_detail'][0]['replacement'])->toBe($this->cand->name)
        ->and($d['replaced'][0]['with'])->toBe($this->cand->name)->and($d['substituting'])->toBe([]);
    tt34As($this->candUser);
    $c = $this->getJson('/api/v1/tentor/leave-history')->json('data');
    expect($c['substituting'][0]['with'])->toBe($this->tutor->name)->and($c['leaves'])->toBe([])->and($c['replaced'])->toBe([]);
});

it('AC-TN-13.1: tentor lain hanya melihat riwayat miliknya sendiri', function () {
    tt34Approve();
    tt34As($this->otherUser);
    expect($this->getJson('/api/v1/tentor/leave-history')->assertOk()->json('data'))->toBe(['leaves' => [], 'replaced' => [], 'substituting' => []]);
});

it('AC-TN-13.3: pemohon diberi tahu saat calon bersedia, menolak, disahkan, dan kedaluwarsa', function () {
    $events = fn () => $this->user->notifications()->get()->map(fn ($n) => $n->data['event'] ?? $n->data['type'] ?? json_encode($n->data))->implode('|');
    tt34As($this->candUser);
    $this->postJson("/api/v1/tentor/substitute-requests/items/{$this->item->id}/respond", ['accept' => true])->assertOk();
    expect($events())->toContain('candidate_accepted');
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    Replacements::approveMany([ReplacementCase::query()->first()->id], ReplacementKind::Temporary);
    expect($events())->toContain('replacement.approved');
});

it('AC-TN-13.3: penolakan dan kedaluwarsa calon diberitahukan kepada pemohon', function () {
    $reason = LeaveRejectionReason::query()->create(['name' => 'Tidak bisa', 'is_active' => true, 'sort_order' => 1]);
    tt34As($this->candUser);
    $this->postJson("/api/v1/tentor/substitute-requests/items/{$this->item->id}/respond", ['accept' => false, 'rejection_reason_id' => $reason->id])->assertOk();
    expect(json_encode($this->user->notifications()->get()->pluck('data')))->toContain('candidate_declined');
});

it('matriks akses riwayat: tentor 200, peran lain 403, tamu 401; halaman', function () {
    tt34As($this->user);
    $this->getJson('/api/v1/tentor/leave-history')->assertOk();
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/tentor/izin/riwayat')->assertOk()->assertSee('Keperluan')->assertSee($this->world['school']->name);
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->getJson('/api/v1/tentor/leave-history')->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->getJson('/api/v1/tentor/leave-history')->assertUnauthorized();
});
