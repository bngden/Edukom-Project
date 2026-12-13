<?php

use App\Domain\Replacement\LeaveRequests;
use App\Domain\Versioning\VersionTimeline;
use App\Enums\LeaveStatus;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\PolicyParameter;
use App\Models\PolicyParameterVersion;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequest;
use App\Models\SubstituteRequestItem;
use App\Models\User;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function tt31Param(string $key, mixed $value): void
{
    $p = PolicyParameter::query()->where('key', $key)->firstOrFail();
    $v = new PolicyParameterVersion(['policy_parameter_id' => $p->id, 'value' => $value, 'effective_from' => config('edukom.policy_base_date')]);
    VersionTimeline::add($v->setRelation('parameter', $p), 'Uji');
}

function tt31As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'planned_leave_deadline', 'admin_service_hours', 'evidence_file_rule', 'admin_leave_decision_minutes', 'substitute_response_hours']);
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->tutor = $this->world['tutor'];
    $this->user = tutorAccount($this->tutor);
    $this->otherUser = tutorAccount($this->world['tutor2']);
    $mine = MeetingTutor::query()->where('tutor_id', $this->tutor->id)->where('is_valid_assignment', true)->pluck('meeting_id');
    $this->mine = Meeting::query()->whereIn('id', $mine)->orderBy('date')->orderBy('starts_at')->get();
    $this->m1 = $this->mine->first();
    $this->m2 = $this->mine->get(1);
    $this->base = ['meeting_ids' => [$this->m1->id], 'reason' => 'Ada keperluan keluarga', 'reason_type' => 'other'];
    Storage::fake();
    Storage::fake('local');
    auth()->forgetGuards();
});

it('AC-TN-09.1/09.4: izin terencana membentuk satu kasus per Pertemuan dan penugasan tidak berubah', function () {
    tt31As($this->user);
    $ids = $this->mine->take(2)->pluck('id')->all();
    $r = $this->postJson('/api/v1/tentor/leave-requests', ['meeting_ids' => $ids] + $this->base)->assertCreated();
    expect($r->json('data.kind'))->toBe('planned')->and($r->json('data.status'))->toBe('pending')->and(count($r->json('data.cases')))->toBe(count($ids));
    expect(ReplacementCase::query()->where('leave_request_id', $r->json('data.id'))->where('is_urgent', false)->where('status', 'waiting_substitute')->count())->toBe(count($ids));
    expect(MeetingTutor::query()->whereIn('meeting_id', $ids)->where('tutor_id', $this->tutor->id)->where('is_valid_assignment', true)->count())->toBe(count($ids));
});

it('AC-TN-09.2: lewat batas izin terencana otomatis menjadi mendesak (Mendadak)', function () {
    $this->travelTo($this->m1->date->subDay()->toDateString().' 08:00:00');
    tt31As($this->user);
    $r = $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertCreated();
    expect($r->json('data.kind'))->toBe('urgent')->and($r->json('data.is_urgent'))->toBeTrue();
    expect(ReplacementCase::query()->firstOrFail()->is_urgent)->toBeTrue();
});

it('AC-TN-09.6: satu Pertemuan satu pengajuan aktif', function () {
    tt31As($this->user);
    $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertCreated();
    $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertStatus(409)->assertJsonPath('code', 'LEAVE_ALREADY_ACTIVE');
    expect(LeaveRequest::query()->count())->toBe(1);
});

it('AC-TN-10.3: setelah jam mulai ditolak', function () {
    $this->travelTo($this->m1->date->toDateString().' '.substr((string) $this->m1->starts_at, 0, 5).':01');
    tt31As($this->user);
    $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertStatus(409)->assertJsonPath('code', 'MEETING_STARTED');
    expect(LeaveRequest::query()->count())->toBe(0);
});

it('AC-TN-09.7: Tentor Pengganti tidak dapat izin atas Pertemuan yang ia gantikan', function () {
    ReplacementCase::query()->create(['meeting_id' => $this->m1->id, 'original_tutor_id' => $this->world['tutor2']->id, 'cause' => 'leave', 'status' => ReplacementStatus::Approved->value, 'candidate_tutor_id' => $this->tutor->id, 'replacement_kind' => 'temporary']);
    tt31As($this->user);
    $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertStatus(409)->assertJsonPath('code', 'SUBSTITUTE_CANNOT_LEAVE');
});

it('AC-TN-10.2: izin sakit mendesak wajib surat dokter; terencana boleh tanpa', function () {
    $sick = ['reason_type' => 'sick'] + $this->base;
    tt31As($this->user);
    $this->postJson('/api/v1/tentor/leave-requests', $sick)->assertCreated();
    ReplacementCase::query()->delete();
    LeaveRequest::query()->delete();
    $this->travelTo($this->m1->date->subDay()->toDateString().' 08:00:00');
    $this->postJson('/api/v1/tentor/leave-requests', $sick)->assertStatus(422);
    expect(LeaveRequest::query()->count())->toBe(0);
    $file = UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf');
    $this->post('/api/v1/tentor/leave-requests', $sick + ['attachment' => $file], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.has_attachment', true);
    $this->post('/api/v1/tentor/leave-requests', ['meeting_ids' => [$this->m2->id], 'reason' => 'x', 'reason_type' => 'other', 'attachment' => UploadedFile::fake()->create('a.exe', 5)], ['Accept' => 'application/json'])->assertStatus(422);
});

it('AC-TN-10.4: mendesak diteruskan ke Admin pada jam layanan dan ke Owner di luar jam layanan', function () {
    $admin = User::factory()->role(Role::Admin)->create();
    $owner = User::factory()->role(Role::Owner)->create();
    tt31Param('admin_service_hours', ['days' => [1, 2, 3, 4, 5, 6, 7], 'start' => '08:00', 'end' => '16:00']);
    $this->travelTo($this->m1->date->subDay()->toDateString().' 10:00:00');
    tt31As($this->user);
    $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertCreated();
    expect($admin->notifications()->count())->toBeGreaterThan(0)->and($owner->notifications()->count())->toBe(0);
    LeaveRequest::query()->update(['status' => 'rejected']);
    ReplacementCase::query()->update(['status' => 'rejected']);
    $this->travelTo($this->m1->date->subDay()->toDateString().' 20:00:00');
    expect(LeaveRequests::adminInService())->toBeFalse();
    $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertCreated();
    expect($owner->notifications()->count())->toBeGreaterThan(0);
});

it('AC-TN-09.5: tarik pengajuan membatalkan kasus dan memberi tahu calon yang sudah diminta', function () {
    tt31As($this->user);
    $id = $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertCreated()->json('data.id');
    $case = ReplacementCase::query()->firstOrFail();
    $cand = $this->world['tutor2'];
    $req = SubstituteRequest::query()->create(['candidate_tutor_id' => $cand->id, 'original_tutor_id' => $this->tutor->id, 'status' => 'waiting_response', 'expires_at' => now()->addDay()]);
    SubstituteRequestItem::query()->create(['substitute_request_id' => $req->id, 'replacement_case_id' => $case->id, 'status' => 'waiting_response']);
    $case->update(['status' => 'waiting_confirmation', 'candidate_tutor_id' => $cand->id]);
    $this->postJson("/api/v1/tentor/leave-requests/{$id}/withdraw")->assertOk()->assertJsonPath('data.status', 'withdrawn');
    expect($case->refresh()->status)->toBe(ReplacementStatus::Withdrawn)->and($case->candidate_tutor_id)->toBeNull()
        ->and(LeaveRequest::query()->find($id)->withdrawn_at)->not->toBeNull()
        ->and($req->refresh()->status)->toBe('cancelled')
        ->and($this->otherUser->notifications()->count())->toBe(1);
    $this->postJson("/api/v1/tentor/leave-requests/{$id}/withdraw")->assertStatus(409)->assertJsonPath('code', 'LEAVE_NOT_WITHDRAWABLE');
    // Sesi dapat diajukan lagi setelah ditarik.
    $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertCreated();
});

it('tarik pengajuan yang sudah disetujui ditolak', function () {
    tt31As($this->user);
    $id = $this->postJson('/api/v1/tentor/leave-requests', $this->base)->json('data.id');
    ReplacementCase::query()->update(['status' => ReplacementStatus::Approved->value]);
    LeaveRequest::query()->update(['status' => LeaveStatus::Approved->value]);
    $this->postJson("/api/v1/tentor/leave-requests/{$id}/withdraw")->assertStatus(409);
});

it('AC-TN-10.5: lampiran sakit hanya dapat dibuka Admin dan Owner', function () {
    $this->travelTo($this->m1->date->subDay()->toDateString().' 08:00:00');
    tt31As($this->user);
    $id = $this->post('/api/v1/tentor/leave-requests', ['reason_type' => 'sick', 'attachment' => UploadedFile::fake()->create('surat.pdf', 20, 'application/pdf')] + $this->base, ['Accept' => 'application/json'])->assertCreated()->json('data.id');
    $url = "/api/v1/leave-requests/{$id}/attachment";
    $this->get($url)->assertForbidden();
    tt31As($this->otherUser);
    $this->get($url)->assertForbidden();
    foreach ([Role::Admin, Role::Owner] as $role) {
        auth()->forgetGuards();
        actingAsRole($role);
        $this->get($url)->assertOk();
    }
    foreach (array_filter(Role::cases(), fn ($r) => ! in_array($r, [Role::Admin, Role::Owner, Role::Tentor], true)) as $role) {
        auth()->forgetGuards();
        actingAsRole($role);
        $this->get($url)->assertForbidden();
    }
});

it('matriks akses: tentor lain 404, peran lain 403, tamu 401', function () {
    tt31As($this->user);
    $id = $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertCreated()->json('data.id');
    expect($this->getJson('/api/v1/tentor/leave-requests')->assertOk()->json('data.0.id'))->toBe($id);
    tt31As($this->otherUser);
    $this->postJson('/api/v1/tentor/leave-requests', $this->base)->assertNotFound();
    $this->postJson("/api/v1/tentor/leave-requests/{$id}/withdraw")->assertNotFound();
    expect($this->getJson('/api/v1/tentor/leave-requests')->json('data'))->toBe([]);
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->getJson('/api/v1/tentor/leave-requests')->assertForbidden();
    $this->postJson("/api/v1/tentor/leave-requests/{$id}/withdraw")->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->getJson('/api/v1/tentor/leave-requests')->assertUnauthorized();
});

it('halaman /tentor/izin tampil untuk tentor, 403 peran lain, redirect tamu', function () {
    tt31As($this->user);
    $this->withHeaders($this->html)->get('/tentor/izin')->assertOk()->assertSee('Izin tidak mengajar')->assertSee('Ajukan izin');
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->withHeaders($this->html)->get('/tentor/izin')->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->withHeaders($this->html)->get('/tentor/izin')->assertRedirect('/login');
});
