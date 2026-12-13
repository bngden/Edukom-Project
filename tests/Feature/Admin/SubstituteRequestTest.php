<?php

use App\Domain\Replacement\SubstituteRequests;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\LeaveRejectionReason;
use App\Models\Meeting;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequest;
use App\Models\Tutor;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'admin_leave_decision_minutes', 'retroactive_leave_correction_days', 'substitute_response_hours']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meetings = Meeting::query()->orderBy('date')->get();
    $this->reason = LeaveRejectionReason::query()->firstOrCreate(['name' => 'Sedang berhalangan'], ['is_active' => true, 'sort_order' => 1]);
});

function deactivate(Tutor $t, string $from = '2026-11-26'): void
{
    test()->postJson("/api/v1/tutors/{$t->id}/status", ['status' => 'inactive', 'effective_from' => $from, 'reason_code' => 'resign'])->assertCreated();
}

it('membentuk kasus penggantian untuk Pertemuan mendatang milik tentor yang dinonaktifkan, tanpa duplikat', function () {
    deactivate($this->world['tutor']);
    $cases = ReplacementCase::query()->where('cause', ReplacementCause::TutorInactive)->get();
    expect($cases)->toHaveCount($this->meetings->count())->and($cases->every(fn ($c) => $c->status === ReplacementStatus::WaitingSubstitute))->toBeTrue();
    expect(SubstituteRequests::syncInactiveCases())->toBe(0);
    $r = $this->getJson('/api/v1/replacement-cases?cause=tutor_inactive')->assertOk();
    expect($r->json('data'))->toHaveCount($this->meetings->count());
});

it('tidak membentuk kasus untuk Pertemuan sebelum tanggal nonaktif berlaku', function () {
    $last = $this->meetings->last()->date->toDateString();
    deactivate($this->world['tutor'], $last);
    expect(ReplacementCase::query()->count())->toBe(1);
});

it('hanya admin yang dapat mengirim permintaan kesediaan', function (Role $role, int $status) {
    deactivate($this->world['tutor']);
    $ids = ReplacementCase::query()->pluck('id')->all();
    actingAsRole($role);
    test()->postJson('/api/v1/replacement-cases/candidates', ['case_ids' => $ids])->assertStatus($status);
    test()->postJson('/api/v1/replacement-cases/request', ['case_ids' => $ids, 'candidate_tutor_id' => $this->world['tutor2']->id])->assertStatus($status === 200 ? 201 : $status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('menampilkan hanya calon aktif yang bebas bentrok, jarak terdekat dahulu', function () {
    deactivate($this->world['tutor']);
    $busy = Tutor::factory()->create(['name' => 'Sibuk']);
    otherMeeting($this->world['school'], otherGroup($this->world), $busy, $this->meetings[0]->date->toDateString(), '07:30:00', '08:30:00');
    $ids = ReplacementCase::query()->pluck('id')->all();
    $names = collect($this->postJson('/api/v1/replacement-cases/candidates', ['case_ids' => $ids])->assertOk()->json('data'))->pluck('name')->all();
    expect($names)->toContain('Nadia Putri')->and($names)->not->toContain('Sibuk')->and($names)->not->toContain('Rizky Pratama');
});

it('mengirim satu permintaan untuk banyak kasus dan Pertemuan yang diterima siap disahkan', function () {
    Notification::fake();
    $this->world['tutor2']->forceFill(['user_id' => tutorAccount($this->world['tutor2'])->id])->save();
    deactivate($this->world['tutor']);
    $ids = ReplacementCase::query()->pluck('id')->all();
    $r = $this->postJson('/api/v1/replacement-cases/request', ['case_ids' => $ids, 'candidate_tutor_id' => $this->world['tutor2']->id])->assertCreated();
    expect(SubstituteRequest::query()->count())->toBe(1)->and($r->json('data.items'))->toHaveCount(count($ids));
    expect(ReplacementCase::query()->where('status', ReplacementStatus::WaitingConfirmation)->count())->toBe(count($ids));

    $items = SubstituteRequest::query()->first()->items;
    SubstituteRequests::respond($items[0], true);
    SubstituteRequests::respond($items[1], false, $this->reason->id, 'Ada acara');
    $first = $items[0]->replacementCase->fresh();
    expect($first->status)->toBe(ReplacementStatus::WaitingAdmin)->and($first->candidate_tutor_id)->toBe($this->world['tutor2']->id);
    expect($items[1]->replacementCase->fresh()->status)->toBe(ReplacementStatus::NeedsFollowUp);

    $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$first->id], 'replacement_kind' => 'temporary'])->assertOk()->assertJsonPath('data.approved.0', $first->id);
});

it('menolak permintaan dari tentor asal berbeda, kasus tidak layak, atau calon bentrok', function () {
    deactivate($this->world['tutor']);
    $ids = ReplacementCase::query()->pluck('id')->all();
    $mix = ReplacementCase::query()->create(['meeting_id' => $this->meetings[0]->id, 'original_tutor_id' => $this->world['tutor2']->id, 'cause' => ReplacementCause::TutorInactive, 'status' => ReplacementStatus::WaitingSubstitute]);
    $this->postJson('/api/v1/replacement-cases/request', ['case_ids' => [$ids[0], $mix->id], 'candidate_tutor_id' => Tutor::factory()->create()->id])->assertStatus(422);
    $this->postJson('/api/v1/replacement-cases/request', ['case_ids' => $ids, 'candidate_tutor_id' => $this->world['tutor']->id])->assertStatus(409)->assertJsonPath('code', 'CANDIDATE_NOT_ELIGIBLE');
    $this->postJson('/api/v1/replacement-cases/request', ['case_ids' => $ids, 'candidate_tutor_id' => $this->world['tutor2']->id])->assertCreated();
    $this->postJson('/api/v1/replacement-cases/request', ['case_ids' => $ids, 'candidate_tutor_id' => $this->world['tutor2']->id])->assertStatus(409)->assertJsonPath('code', 'CASE_STATE_CONFLICT');
});

it('permintaan yang tidak ditanggapi sampai batas waktu kedaluwarsa dan kasus dicarikan lagi', function () {
    deactivate($this->world['tutor']);
    $ids = ReplacementCase::query()->pluck('id')->all();
    $this->postJson('/api/v1/replacement-cases/request', ['case_ids' => $ids, 'candidate_tutor_id' => $this->world['tutor2']->id])->assertCreated();
    expect(SubstituteRequests::expireOverdue())->toBe(0);
    $this->travelTo(now()->addHours(25));
    expect(SubstituteRequests::expireOverdue())->toBe(count($ids));
    expect(SubstituteRequest::query()->first()->status)->toBe('expired')->and(ReplacementCase::query()->where('status', ReplacementStatus::NeedsFollowUp)->count())->toBe(count($ids));
    $item = SubstituteRequest::query()->first()->items->first();
    expect(fn () => SubstituteRequests::respond($item, true))->toThrow(ApiException::class);
    $this->postJson('/api/v1/replacement-cases/request', ['case_ids' => $ids, 'candidate_tutor_id' => $this->world['tutor2']->id])->assertCreated();
});

it('admin membatalkan permintaan yang masih menunggu', function () {
    deactivate($this->world['tutor']);
    $ids = ReplacementCase::query()->pluck('id')->all();
    $id = $this->postJson('/api/v1/replacement-cases/request', ['case_ids' => $ids, 'candidate_tutor_id' => $this->world['tutor2']->id])->json('data.id');
    $this->postJson("/api/v1/substitute-requests/{$id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
    expect(ReplacementCase::query()->where('status', ReplacementStatus::WaitingSubstitute)->count())->toBe(count($ids));
    $this->postJson("/api/v1/substitute-requests/{$id}/cancel")->assertStatus(409);
});

it('halaman pengesahan menampilkan kasus tentor nonaktif dan formulir permintaan', function () {
    deactivate($this->world['tutor']);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/admin/pengesahan-pengganti?cause=tutor_inactive')
        ->assertOk()->assertSee('Tentor nonaktif')->assertSee('Kirim permintaan kesediaan');
});
