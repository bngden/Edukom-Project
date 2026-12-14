<?php

use App\Domain\Versioning\VersionTimeline;
use App\Enums\LeaveKind;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\LeaveRejectionReason;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\PolicyParameter;
use App\Models\PolicyParameterVersion;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequest;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Support\Facades\Notification;

function ow04Param(string $key, mixed $value): void
{
    $p = PolicyParameter::query()->where('key', $key)->firstOrFail();
    $v = new PolicyParameterVersion(['policy_parameter_id' => $p->id, 'value' => $value, 'effective_from' => config('edukom.policy_base_date')]);
    VersionTimeline::add($v->setRelation('parameter', $p), 'Uji');
}

function ow04Case(Meeting $m, ?Tutor $candidate, bool $urgent = true, ?ReplacementStatus $status = null): ReplacementCase
{
    $original = $m->tutors()->firstOrFail()->tutor;
    $leave = LeaveRequest::query()->create(['tutor_id' => $original->id, 'kind' => $urgent ? LeaveKind::Urgent : LeaveKind::Planned, 'reason' => 'Sakit mendadak', 'submitted_at' => now()]);
    $case = ReplacementCase::query()->create(['meeting_id' => $m->id, 'original_tutor_id' => $original->id, 'cause' => ReplacementCause::Leave, 'leave_request_id' => $leave->id, 'is_urgent' => $urgent,
        'status' => $status ?? ($candidate ? ReplacementStatus::WaitingAdmin : ReplacementStatus::WaitingSubstitute), 'candidate_tutor_id' => $candidate?->id]);
    if ($candidate) {
        $req = SubstituteRequest::query()->create(['candidate_tutor_id' => $candidate->id, 'original_tutor_id' => $original->id, 'status' => 'answered', 'expires_at' => now()->addDay()]);
        SubstituteRequestItem::query()->create(['substitute_request_id' => $req->id, 'replacement_case_id' => $case->id, 'status' => 'accepted']);
    }

    return $case;
}

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00'); // Rabu 10.00 WIB
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'admin_leave_decision_minutes', 'retroactive_leave_correction_days', 'admin_service_hours', 'escalation_deadline']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meetings = Meeting::query()->orderBy('date')->get();
    $this->reason = LeaveRejectionReason::query()->firstOrCreate(['name' => 'Tidak ada alasan kuat'], ['is_active' => true, 'sort_order' => 1]);
    ow04Param('admin_service_hours', ['days' => [1, 2, 3, 4, 5, 6, 7], 'start' => '08:00', 'end' => '16:00']);
    $this->owner = actingAsRole(Role::Owner);
    auth()->forgetGuards();
    $this->offHours = fn () => $this->travelTo('2026-11-25 20:00:00');
});

it('AC-OW-04.1 daftar izin mendesak hanya terlihat di luar jam layanan Admin', function () {
    $case = ow04Case($this->meetings[0], $this->world['tutor2']);
    ow04Case($this->meetings[1], null, false);
    $this->actingAs($this->owner, 'web');

    $r = $this->getJson('/api/v1/owner/urgent-leaves')->assertOk()->assertJsonPath('meta.admin_in_service', true);
    expect($r->json('data'))->toBe([]);

    ($this->offHours)();
    $r = $this->getJson('/api/v1/owner/urgent-leaves')->assertOk()->assertJsonPath('meta.admin_in_service', false);
    expect($r->json('data'))->toHaveCount(1)->and($r->json('data.0.id'))->toBe($case->id)->and($r->json('data.0.candidate.name'))->toBe($this->world['tutor2']->name)
        ->and($r->json('data.0.leave.reason'))->toBe('Sakit mendadak')->and($r->json('data.0.meeting.school'))->not->toBeEmpty();
});

it('AC-OW-04.2/04.3 sahkan lewat pemeriksaan kelayakan yang sama dengan Admin; dalam jam layanan ditolak', function () {
    Notification::fake();
    $case = ow04Case($this->meetings[0], $this->world['tutor2']);
    $this->actingAs($this->owner, 'web');

    $this->postJson("/api/v1/owner/urgent-leaves/{$case->id}/approve")->assertConflict()->assertJsonPath('code', 'ADMIN_IN_SERVICE');
    ($this->offHours)();
    $this->postJson("/api/v1/owner/urgent-leaves/{$case->id}/approve")->assertOk()->assertJsonPath('data.status', 'approved');

    expect(MeetingTutor::query()->where('meeting_id', $this->meetings[0]->id)->where('is_valid_assignment', true)->pluck('tutor_id')->all())->toContain($this->world['tutor2']->id);

    // calon bentrok/tidak layak tidak dapat disahkan Owner, sama seperti Admin
    $blocked = ow04Case($this->meetings[1], null);
    $this->postJson("/api/v1/owner/urgent-leaves/{$blocked->id}/approve")->assertConflict()->assertJsonPath('code', 'CASE_NOT_APPROVABLE');
});

it('AC-OW-04.2 tolak izin dengan alasan baku aktif; Pertemuan kembali kepada tentor asal', function () {
    $case = ow04Case($this->meetings[0], $this->world['tutor2']);
    ($this->offHours)();
    $this->actingAs($this->owner, 'web');

    $this->postJson("/api/v1/owner/urgent-leaves/{$case->id}/reject", [])->assertUnprocessable();
    $this->postJson("/api/v1/owner/urgent-leaves/{$case->id}/reject", ['rejection_reason_id' => 99999])->assertUnprocessable();
    $this->postJson("/api/v1/owner/urgent-leaves/{$case->id}/reject", ['rejection_reason_id' => $this->reason->id, 'note' => 'Tidak mendesak'])->assertOk()->assertJsonPath('data.status', 'rejected');
    expect($case->fresh()->rejection_reason_id)->toBe($this->reason->id)->and($case->fresh()->candidate_tutor_id)->toBeNull();
});

it('AC-OW-04.4 keputusan memberi tahu tentor asal, pengganti, dan Admin serta tercatat pada riwayat', function () {
    $case = ow04Case($this->meetings[0], $this->world['tutor2']);
    $originalUser = tutorAccount($this->world['tutor']);
    $candidateUser = tutorAccount($this->world['tutor2']);
    auth()->forgetGuards();
    ($this->offHours)();
    Notification::fake();
    $this->actingAs($this->owner, 'web');
    $this->postJson("/api/v1/owner/urgent-leaves/{$case->id}/approve")->assertOk();

    Notification::assertSentTo($this->admin, EdukomNotification::class, fn ($n) => $n->event === 'replacement.owner_processed');
    Notification::assertSentTo($originalUser, EdukomNotification::class, fn ($n) => $n->event === 'replacement.approved');
    Notification::assertSentTo($candidateUser, EdukomNotification::class, fn ($n) => $n->event === 'replacement.assigned');
    expect(AuditLog::query()->where('action', 'replacement.approved')->where('actor_id', $this->owner->id)->exists())->toBeTrue();
});

it('izin yang bukan mendesak tidak dapat diproses Owner', function () {
    $case = ow04Case($this->meetings[0], $this->world['tutor2'], false);
    ($this->offHours)();
    $this->actingAs($this->owner, 'web');
    $this->postJson("/api/v1/owner/urgent-leaves/{$case->id}/approve")->assertConflict()->assertJsonPath('code', 'NOT_URGENT_LEAVE');
});

it('AC-OW-05.1 Owner melihat kasus Dieskalasi dengan riwayat permintaan dan catatan koordinasi', function () {
    $case = ow04Case($this->meetings[0], null, true, ReplacementStatus::Escalated);
    $case->forceFill(['escalation_note' => 'Sekolah sudah dihubungi'])->save();
    $req = SubstituteRequest::query()->create(['candidate_tutor_id' => $this->world['tutor2']->id, 'original_tutor_id' => $case->original_tutor_id, 'status' => 'answered', 'expires_at' => now()->addDay()]);
    SubstituteRequestItem::query()->create(['substitute_request_id' => $req->id, 'replacement_case_id' => $case->id, 'status' => 'declined']);
    ow04Case($this->meetings[1], null, true, ReplacementStatus::NeedsFollowUp);
    $this->actingAs($this->owner, 'web');

    $r = $this->getJson('/api/v1/owner/escalations')->assertOk();
    expect($r->json('data'))->toHaveCount(1)->and($r->json('data.0.escalation_note'))->toBe('Sekolah sudah dihubungi')
        ->and($r->json('data.0.history.0.candidate'))->toBe($this->world['tutor2']->name)->and($r->json('data.0.meeting.group'))->not->toBeEmpty();
});

it('AC-OW-05.2 keputusan wajib bercatatan; Tetapkan Pengganti berlaku langsung dengan pemeriksaan kelayakan', function () {
    $case = ow04Case($this->meetings[0], null, true, ReplacementStatus::Escalated);
    $this->actingAs($this->owner, 'web');
    $url = "/api/v1/owner/escalations/{$case->id}/decide";

    $this->postJson($url, ['decision' => 'cancel'])->assertUnprocessable();
    $this->postJson($url, ['decision' => 'cancel', 'note' => '   '])->assertUnprocessable();
    $this->postJson($url, ['decision' => 'abaikan', 'note' => 'x'])->assertUnprocessable();
    $this->postJson($url, ['decision' => 'assign', 'note' => 'Sudah telepon'])->assertUnprocessable();

    $this->postJson($url, ['decision' => 'assign', 'note' => 'Sudah dihubungi, bersedia', 'candidate_tutor_id' => $this->world['tutor2']->id])->assertOk()->assertJsonPath('data.status', 'approved');
    $c = $case->fresh();
    expect($c->owner_decision)->toBe('assign')->and($c->owner_decision_note)->toBe('Sudah dihubungi, bersedia')->and($c->owner_decided_by)->toBe($this->owner->id)
        ->and(MeetingTutor::query()->where('meeting_id', $this->meetings[0]->id)->where('is_valid_assignment', true)->pluck('tutor_id')->all())->toContain($this->world['tutor2']->id);
    $this->postJson($url, ['decision' => 'cancel', 'note' => 'lagi'])->assertConflict()->assertJsonPath('code', 'CASE_STATE_CONFLICT');
});

it('AC-OW-05.2/05.3 Jadwalkan Ulang dan Batalkan diteruskan kepada Admin untuk dicatat pada jadwal', function () {
    Notification::fake();
    $a = ow04Case($this->meetings[0], null, true, ReplacementStatus::Escalated);
    $b = ow04Case($this->meetings[1], null, true, ReplacementStatus::Escalated);
    $this->actingAs($this->owner, 'web');

    $this->postJson("/api/v1/owner/escalations/{$a->id}/decide", ['decision' => 'reschedule', 'note' => 'Pindah pekan depan'])->assertOk()->assertJsonPath('data.owner_decision', 'reschedule');
    $this->postJson("/api/v1/owner/escalations/{$b->id}/decide", ['decision' => 'cancel', 'note' => 'Tidak ada tentor'])->assertOk()->assertJsonPath('data.owner_decision', 'cancel');
    expect($a->fresh()->status)->toBe(ReplacementStatus::Escalated)->and($a->fresh()->owner_decision_note)->toBe('Pindah pekan depan');
    Notification::assertSentTo($this->admin, EdukomNotification::class, fn ($n) => $n->event === 'replacement.owner_decided');

    // Admin mencatat pada jadwal (AD-18); Pertemuan batal tidak dibayarkan (AC-OW-05.4 ditangani AD-18/honorarium)
    auth()->forgetGuards();
    $this->actingAs($this->admin, 'web');
    $this->postJson("/api/v1/replacement-cases/{$b->id}/apply-decision", ['reason' => 'Tidak ada tentor', 'coordination_result' => 'Sekolah paham'])->assertOk();
    expect($b->fresh()->status)->toBe(ReplacementStatus::Cancelled);
});

it('halaman web Owner: dua tab, sahkan, tolak, dan putuskan', function () {
    $urgent = ow04Case($this->meetings[0], $this->world['tutor2']);
    $esc = ow04Case($this->meetings[1], null, true, ReplacementStatus::Escalated);
    $this->withHeaders(['Accept' => 'text/html', 'Referer' => 'http://localhost']);
    $this->actingAs($this->owner, 'web');

    $this->get('/owner/eskalasi')->assertOk()->assertSee('Admin sedang dalam jam layanan');
    ($this->offHours)();
    $this->get('/owner/eskalasi')->assertOk()->assertSee($this->world['tutor']->name)->assertSee('Sahkan pengganti');
    $this->get('/owner/eskalasi?tab=tanpa-pengganti')->assertOk()->assertSee('Simpan keputusan');
    $this->post("/owner/eskalasi/{$esc->id}/putuskan", ['decision' => 'cancel', 'note' => ''])->assertSessionHasErrors('note');
    $this->post("/owner/eskalasi/{$esc->id}/putuskan", ['decision' => 'cancel', 'note' => 'Batal'])->assertRedirect();
    $this->post("/owner/eskalasi/{$urgent->id}/tolak", ['rejection_reason_id' => $this->reason->id])->assertRedirect();
    expect($urgent->fresh()->status)->toBe(ReplacementStatus::Rejected);
});

it('matriks akses: hanya Owner; Admin, Tentor, Kurir 403 dan tamu 401', function () {
    $case = ow04Case($this->meetings[0], $this->world['tutor2']);
    auth()->forgetGuards();
    $this->flushSession();
    $this->getJson('/api/v1/owner/urgent-leaves')->assertUnauthorized();

    foreach ([Role::Admin, Role::Tentor, Role::Kurir] as $role) {
        actingAsRole($role);
        $this->getJson('/api/v1/owner/urgent-leaves')->assertForbidden();
        $this->getJson('/api/v1/owner/escalations')->assertForbidden();
        $this->postJson("/api/v1/owner/urgent-leaves/{$case->id}/approve")->assertForbidden();
        $this->postJson("/api/v1/owner/urgent-leaves/{$case->id}/reject", ['rejection_reason_id' => 1])->assertForbidden();
        $this->postJson("/api/v1/owner/escalations/{$case->id}/decide", ['decision' => 'cancel', 'note' => 'x'])->assertForbidden();
        $this->get('/owner/eskalasi')->assertForbidden();
    }
    expect($case->fresh()->status)->toBe(ReplacementStatus::WaitingAdmin);
});
