<?php

use App\Domain\Replacement\Replacements;
use App\Enums\LeaveKind;
use App\Enums\LeaveStatus;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\LeaveRejectionReason;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequest;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'admin_leave_decision_minutes', 'retroactive_leave_correction_days']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meetings = Meeting::query()->orderBy('date')->get();
    $this->reason = LeaveRejectionReason::query()->firstOrCreate(['name' => 'Tidak ada alasan kuat'], ['is_active' => true, 'sort_order' => 1]);
});

function leaveCase(Meeting $m, ?Tutor $candidate = null, array $over = []): ReplacementCase
{
    $original = $m->tutors()->firstOrFail()->tutor;
    $leave = LeaveRequest::query()->create(['tutor_id' => $original->id, 'kind' => LeaveKind::Planned, 'reason' => 'Acara keluarga', 'submitted_at' => now()]);

    $case = ReplacementCase::query()->create(array_merge(['meeting_id' => $m->id, 'original_tutor_id' => $original->id, 'cause' => ReplacementCause::Leave, 'leave_request_id' => $leave->id,
        'status' => $candidate ? ReplacementStatus::WaitingAdmin : ReplacementStatus::WaitingSubstitute, 'candidate_tutor_id' => $candidate?->id], $over));
    if ($candidate) {
        $req = SubstituteRequest::query()->create(['candidate_tutor_id' => $candidate->id, 'original_tutor_id' => $original->id, 'status' => 'answered', 'expires_at' => now()->addDay()]);
        SubstituteRequestItem::query()->create(['substitute_request_id' => $req->id, 'replacement_case_id' => $case->id, 'status' => 'accepted']);
    }

    return $case;
}

it('hanya admin yang dapat menangani pengesahan pengganti', function (Role $role, int $status) {
    $case = leaveCase($this->meetings[0], $this->world['tutor2']);
    actingAsRole($role);
    test()->getJson('/api/v1/replacement-cases')->assertStatus($status);
    test()->getJson("/api/v1/replacement-cases/{$case->id}/candidates")->assertStatus($status);
    test()->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$case->id], 'replacement_kind' => 'temporary'])->assertStatus($status);
    test()->postJson("/api/v1/replacement-cases/{$case->id}/cancel", ['reason' => 'x'])->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);

it('menaruh izin mendesak dan Pertemuan terdekat di atas antrean', function () {
    $a = leaveCase($this->meetings[2]);
    $b = leaveCase($this->meetings[0]);
    $c = leaveCase($this->meetings[1], null, ['is_urgent' => true]);
    $ids = collect($this->getJson('/api/v1/replacement-cases')->assertOk()->json('data'))->pluck('id')->all();
    expect($ids)->toBe([$c->id, $b->id, $a->id]);
});

it('mengesahkan pengganti sementara, memindahkan penugasan, mencatat audit, dan memberi tahu pihak terkait', function () {
    Notification::fake();
    $this->world['tutor']->forceFill(['user_id' => tutorAccount($this->world['tutor'])->id])->save();
    $case = leaveCase($this->meetings[0], $this->world['tutor2']);
    $r = $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$case->id], 'replacement_kind' => 'temporary'])->assertOk();
    expect($r->json('data.approved'))->toBe([$case->id])->and($r->json('data.failed'))->toBe([]);
    expect($case->fresh()->status)->toBe(ReplacementStatus::Approved)->and($case->fresh()->leaveRequest->status)->toBe(LeaveStatus::Approved);
    expect(MeetingTutor::query()->where('meeting_id', $this->meetings[0]->id)->where('is_valid_assignment', true)->pluck('tutor_id')->all())->toBe([$this->world['tutor2']->id]);
    expect(AuditLog::query()->where('action', 'replacement.approved')->exists())->toBeTrue();
    Notification::assertSentTo($this->admin, EdukomNotification::class, fn ($n) => $n->event === 'replacement.attendance_changed');
});

it('tidak mengubah penugasan selama belum disahkan', function () {
    $case = leaveCase($this->meetings[0], $this->world['tutor2']);
    expect(MeetingTutor::query()->where('meeting_id', $case->meeting_id)->value('tutor_id'))->toBe($this->world['tutor']->id);
});

it('menolak pengesahan bila calon bentrok jadwal atau belum bersedia, dan kasus tetap menunggu', function () {
    $m = $this->meetings[0];
    otherMeeting($this->world['school'], otherGroup($this->world), $this->world['tutor2'], $m->date->toDateString(), '07:30:00', '08:30:00');
    $case = leaveCase($m, $this->world['tutor2']);
    $r = $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$case->id], 'replacement_kind' => 'temporary'])->assertOk();
    expect($r->json('data.approved'))->toBe([])->and($r->json('data.failed.0.reasons.0'))->toContain('Bentrok');
    expect($case->fresh()->status)->toBe(ReplacementStatus::WaitingAdmin);

    $m2 = $this->meetings[1];
    $noWilling = leaveCase($m2, null, ['status' => ReplacementStatus::WaitingAdmin, 'candidate_tutor_id' => $this->world['tutor2']->id]);
    $r = $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$noWilling->id], 'replacement_kind' => 'temporary'])->assertOk();
    expect($r->json('data.failed.0.reasons.0'))->toContain('belum menyatakan bersedia');
});

it('sementara berdiri sendiri: kasus lolos disahkan walau kasus lain gagal', function () {
    $ok = leaveCase($this->meetings[0], $this->world['tutor2']);
    $bad = leaveCase($this->meetings[1]);
    $r = $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$ok->id, $bad->id], 'replacement_kind' => 'temporary'])->assertOk();
    expect($r->json('data.approved'))->toBe([$ok->id])->and($r->json('data.failed.0.case_id'))->toBe($bad->id);
});

it('penggantian tetap harus mencakup seluruh Pertemuan tentor asal yang tersisa dan gagal bersama bila kurang', function () {
    $all = $this->meetings->map(fn ($m) => leaveCase($m, $this->world['tutor2']));
    $r = $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$all[0]->id], 'replacement_kind' => 'permanent'])->assertOk();
    expect($r->json('data.approved'))->toBe([])->and($r->json('data.failed.0.reasons.0'))->toContain('seluruh Pertemuan');
    expect($all[0]->fresh()->status)->toBe(ReplacementStatus::WaitingAdmin);

    $r = $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => $all->pluck('id')->all(), 'replacement_kind' => 'permanent'])->assertOk();
    expect($r->json('data.approved'))->toHaveCount($all->count());
    expect($all->every(fn ($c) => $c->fresh()->replacement_kind->value === 'permanent'))->toBeTrue();
});

it('menolak izin dengan alasan baku dan mengembalikan Pertemuan kepada tentor asal', function () {
    Notification::fake();
    $case = leaveCase($this->meetings[0], $this->world['tutor2']);
    $this->postJson("/api/v1/replacement-cases/{$case->id}/reject-leave", [])->assertStatus(422);
    $this->postJson("/api/v1/replacement-cases/{$case->id}/reject-leave", ['rejection_reason_id' => 99999])->assertStatus(422);
    $this->postJson("/api/v1/replacement-cases/{$case->id}/reject-leave", ['rejection_reason_id' => $this->reason->id, 'note' => 'Tidak cukup'])->assertOk()->assertJsonPath('data.status', 'rejected');
    expect(MeetingTutor::query()->where('meeting_id', $case->meeting_id)->value('tutor_id'))->toBe($this->world['tutor']->id);
    expect($case->fresh()->leaveRequest->status)->toBe(LeaveStatus::Rejected);
    $this->postJson("/api/v1/replacement-cases/{$case->id}/reject-leave", ['rejection_reason_id' => $this->reason->id])->assertStatus(409)->assertJsonPath('code', 'CASE_STATE_CONFLICT');
});

it('menolak calon: kasus kembali menunggu pengganti dan kesediaan lama dibatalkan', function () {
    $case = leaveCase($this->meetings[0], $this->world['tutor2']);
    $this->postJson("/api/v1/replacement-cases/{$case->id}/reject-candidate", ['rejection_reason_id' => $this->reason->id])->assertOk()->assertJsonPath('data.status', 'waiting_substitute');
    expect($case->fresh()->candidate_tutor_id)->toBeNull()->and($case->items()->first()->status->value)->toBe('admin_rejected');
});

it('menetapkan pengganti langsung hanya dengan catatan kesediaan dan lolos pemeriksaan', function () {
    $case = leaveCase($this->meetings[0]);
    $this->postJson("/api/v1/replacement-cases/{$case->id}/assign-direct", ['candidate_tutor_id' => $this->world['tutor2']->id])->assertStatus(422);
    $this->postJson("/api/v1/replacement-cases/{$case->id}/assign-direct", ['candidate_tutor_id' => $this->world['tutor2']->id, 'willingness_note' => 'Bersedia lewat telepon'])
        ->assertOk()->assertJsonPath('data.status', 'approved')->assertJsonPath('data.is_direct', true);
    expect(MeetingTutor::query()->where('meeting_id', $case->meeting_id)->value('tutor_id'))->toBe($this->world['tutor2']->id);
});

it('menolak penetapan langsung kepada tentor nonaktif atau bentrok', function () {
    $m = $this->meetings[0];
    otherMeeting($this->world['school'], otherGroup($this->world), $this->world['tutor2'], $m->date->toDateString(), '07:30:00', '08:30:00');
    $case = leaveCase($m);
    $this->postJson("/api/v1/replacement-cases/{$case->id}/assign-direct", ['candidate_tutor_id' => $this->world['tutor2']->id, 'willingness_note' => 'ok'])
        ->assertStatus(409)->assertJsonPath('code', 'CANDIDATE_NOT_ELIGIBLE');
    expect($case->fresh()->status)->toBe(ReplacementStatus::WaitingSubstitute);
});

it('memberi peringkat calon: layak dahulu, lalu yang bersedia', function () {
    $case = leaveCase($this->meetings[0], $this->world['tutor2']);
    $other = Tutor::factory()->create(['name' => 'Aaa Calon']);
    $r = $this->getJson("/api/v1/replacement-cases/{$case->id}/candidates")->assertOk();
    $names = collect($r->json('data'))->pluck('name')->all();
    expect($names)->toBe(['Nadia Putri', 'Aaa Calon'])->and($names)->not->toContain('Rizky Pratama');
});

it('membatalkan izin yang disetujui dan mengembalikan penugasan ke tentor asal yang aktif', function () {
    $case = leaveCase($this->meetings[0], $this->world['tutor2']);
    $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$case->id], 'replacement_kind' => 'temporary'])->assertOk();
    $this->postJson("/api/v1/replacement-cases/{$case->id}/cancel", ['reason' => 'Acara batal'])->assertOk()->assertJsonPath('data.status', 'cancelled');
    expect(MeetingTutor::query()->where('meeting_id', $case->meeting_id)->value('tutor_id'))->toBe($this->world['tutor']->id);
    expect(AuditLog::query()->where('action', 'replacement.leave_cancelled')->exists())->toBeTrue();
});

it('memproses setelah Pertemuan dimulai hanya sebagai koreksi beralasan dalam batas hari', function () {
    $m = $this->meetings[0];
    $case = leaveCase($m, $this->world['tutor2']);
    $this->travelTo($m->date->toImmutable()->setTime(9, 0));
    $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$case->id], 'replacement_kind' => 'temporary'])->assertOk();
    expect($case->fresh()->status)->toBe(ReplacementStatus::WaitingAdmin);

    $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$case->id], 'replacement_kind' => 'temporary', 'correction_reason' => 'Izin lisan baru dilaporkan'])->assertOk();
    expect($case->fresh()->status)->toBe(ReplacementStatus::Approved)->and($case->fresh()->is_correction)->toBeTrue();
    expect(AuditLog::query()->where('action', 'replacement.corrected')->exists())->toBeTrue();

    $late = leaveCase($this->meetings[1], $this->world['tutor2']);
    $this->travelTo($this->meetings[1]->date->toImmutable()->addDays(10));
    $r = $this->postJson('/api/v1/replacement-cases/approve', ['case_ids' => [$late->id], 'replacement_kind' => 'temporary', 'correction_reason' => 'terlambat'])->assertOk();
    expect($r->json('data.failed.0.reasons.0'))->toContain('Batas koreksi');
});

it('mengirim satu pengingat ke Admin saat batas keputusan mendekat', function () {
    Notification::fake();
    $m = $this->meetings[0];
    $case = leaveCase($m);
    expect(Replacements::sendDecisionReminders())->toBe(0);
    $this->travelTo(Replacements::decisionDeadline($m)->subMinutes(30));
    expect(Replacements::sendDecisionReminders())->toBe(1)->and(Replacements::sendDecisionReminders())->toBe(0);
    Notification::assertSentTo($this->admin, EdukomNotification::class, fn ($n) => $n->event === 'replacement.deadline_near');
    expect($case->fresh()->reminded_at)->not->toBeNull();
});

it('menampilkan halaman pengesahan pengganti untuk admin saja', function () {
    leaveCase($this->meetings[0], $this->world['tutor2']);
    $html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($html)->get('/admin/pengesahan-pengganti')->assertOk()->assertSee('Acara keluarga')->assertSee('Nadia Putri');
    actingAsRole(Role::Owner);
    $this->withHeaders($html)->get('/admin/pengesahan-pengganti')->assertForbidden();
});
