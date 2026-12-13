<?php

use App\Domain\Replacement\SubstituteRequests;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\LeaveRejectionReason;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequest;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use App\Models\TutorStatusChange;
use App\Models\User;
use Database\Seeders\PolicyParameterSeeder;

function tt32As($u): void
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
    $this->c1 = $this->world['tutor2'];
    $this->c1User = tutorAccount($this->c1);
    $this->c2 = Tutor::factory()->create(['name' => 'Candra Wijaya']);
    $this->c2User = tutorAccount($this->c2);
    $mine = MeetingTutor::query()->where('tutor_id', $this->tutor->id)->where('is_valid_assignment', true)->pluck('meeting_id');
    $this->m1 = Meeting::query()->whereIn('id', $mine)->orderBy('date')->orderBy('starts_at')->first();
    $this->base = ['meeting_ids' => [$this->m1->id], 'reason' => 'Keperluan keluarga', 'reason_type' => 'other'];
    tt32As($this->user);
    $this->leaveId = $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertCreated()->json('data.id');
    $this->url = "/api/v1/tentor/leave-requests/{$this->leaveId}";
});

it('AC-TN-11.1/11.2: daftar calon tanpa alamat atau koordinat, dengan nama, ketersediaan dan jarak', function () {
    $r = $this->getJson($this->url.'/candidates')->assertOk();
    $names = collect($r->json('data'))->pluck('name')->all();
    expect($names)->toContain('Nadia Putri', 'Candra Wijaya')->not->toContain('Rizky Pratama');
    $raw = json_encode($r->json());
    foreach (['address', 'alamat', 'latitude', 'longitude', 'lat', 'lng'] as $k) {
        expect(strtolower($raw))->not->toContain('"'.$k.'"');
    }
    expect(array_keys($r->json('data.0')))->toContain('availability', 'distance_km', 'warnings', 'selectable');
});

it('AC-TN-11.1: calon nonaktif atau bentrok tidak muncul', function () {
    TutorStatusChange::query()->create(['tutor_id' => $this->c2->id, 'status' => 'inactive', 'effective_from' => '2026-01-01', 'reason' => 'uji']);
    MeetingTutor::query()->create(['meeting_id' => $this->m1->id, 'tutor_id' => $this->c1->id, 'is_valid_assignment' => true]);
    $names = collect($this->getJson($this->url.'/candidates')->json('data'))->pluck('name')->all();
    expect($names)->not->toContain('Candra Wijaya')->not->toContain('Nadia Putri');
});

it('AC-TN-11.4: terencana, permintaan kedua ditolak selama yang pertama menunggu', function () {
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c1->id])->assertCreated();
    expect(ReplacementCase::query()->first()->status)->toBe(ReplacementStatus::WaitingConfirmation)->and($this->c1User->notifications()->count())->toBe(1);
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c2->id])->assertStatus(409)->assertJsonPath('code', 'REQUEST_PENDING');
    expect(SubstituteRequest::query()->count())->toBe(1);
});

it('AC-TN-11.4: mendesak, beberapa calon sekaligus; penerima pertama dipakai dan lainnya dibatalkan', function () {
    ReplacementCase::query()->update(['is_urgent' => true]);
    LeaveRequest::query()->update(['kind' => 'urgent']);
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c1->id])->assertCreated();
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c2->id])->assertCreated();
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c2->id])->assertStatus(409)->assertJsonPath('code', 'CANDIDATE_ALREADY_REQUESTED');
    expect(SubstituteRequest::query()->count())->toBe(2);
    $items = SubstituteRequestItem::query()->with('request')->get();
    $second = $items->first(fn ($i) => $i->request->candidate_tutor_id === $this->c2->id);
    SubstituteRequests::respond($second, true);
    $case = ReplacementCase::query()->first();
    expect($case->status)->toBe(ReplacementStatus::WaitingAdmin)->and($case->candidate_tutor_id)->toBe($this->c2->id);
    $first = $items->first(fn ($i) => $i->request->candidate_tutor_id === $this->c1->id)->refresh();
    expect($first->status->value)->toBe('cancelled')->and($this->c1User->notifications()->count())->toBe(2);
});

it('AC-TN-11.5: semua calon menolak membuat kasus Perlu Tindak Lanjut; satu menolak, yang lain menunggu tetap menunggu', function () {
    ReplacementCase::query()->update(['is_urgent' => true]);
    LeaveRequest::query()->update(['kind' => 'urgent']);
    $reason = LeaveRejectionReason::query()->create(['name' => 'Tidak bisa', 'is_active' => true, 'sort_order' => 1]);
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c1->id])->assertCreated();
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c2->id])->assertCreated();
    $items = SubstituteRequestItem::query()->orderBy('id')->get();
    SubstituteRequests::respond($items[0], false, $reason->id);
    expect(ReplacementCase::query()->first()->status)->toBe(ReplacementStatus::WaitingConfirmation);
    SubstituteRequests::respond($items[1], false, $reason->id);
    expect(ReplacementCase::query()->first()->status)->toBe(ReplacementStatus::NeedsFollowUp);
});

it('AC-TN-11.5: Tentor menandai tanpa pengganti', function () {
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c1->id])->assertCreated();
    $admin = User::factory()->role(Role::Admin)->create();
    $this->postJson($this->url.'/no-substitute', ['note' => 'Sudah tanya semua'])->assertOk();
    expect(ReplacementCase::query()->first()->status)->toBe(ReplacementStatus::NeedsFollowUp)
        ->and(SubstituteRequestItem::query()->first()->status->value)->toBe('cancelled')
        ->and($admin->notifications()->count())->toBeGreaterThan(0);
});

it('calon tidak layak ditolak 409', function () {
    MeetingTutor::query()->create(['meeting_id' => $this->m1->id, 'tutor_id' => $this->c1->id, 'is_valid_assignment' => true]);
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c1->id])->assertStatus(409)->assertJsonPath('code', 'CANDIDATE_NOT_ELIGIBLE');
});

it('izin yang ditarik tidak dapat dikirimi permintaan', function () {
    $this->postJson($this->url.'/withdraw')->assertOk();
    $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c1->id])->assertStatus(409);
});

it('matriks akses: tentor lain 404, peran lain 403, tamu 401', function () {
    $calls = fn () => [$this->getJson($this->url.'/candidates'), $this->postJson($this->url.'/substitute-requests', ['candidate_tutor_id' => $this->c1->id]), $this->postJson($this->url.'/no-substitute')];
    tt32As($this->c1User);
    foreach ($calls() as $r) {
        $r->assertNotFound();
    }
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    foreach ($calls() as $r) {
        $r->assertForbidden();
    }
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    foreach ($calls() as $r) {
        $r->assertUnauthorized();
    }
});

it('halaman calon tampil untuk pemilik, 404 untuk tentor lain', function () {
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($h)->get("/tentor/izin/{$this->leaveId}/calon")->assertOk()->assertSee('Pilih calon pengganti')->assertSee('Nadia Putri');
    $this->withHeaders($h)->get('/tentor/izin')->assertSee("izin/{$this->leaveId}/calon", false);
    tt32As($this->c1User);
    $this->withHeaders($h)->get("/tentor/izin/{$this->leaveId}/calon")->assertNotFound();
});
