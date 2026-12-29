<?php

use App\Domain\Administration\AssessmentActivities;
use App\Enums\FollowUpCause;
use App\Enums\FollowUpStatus;
use App\Enums\Role;
use App\Models\AssessmentActivity;
use App\Models\AssessmentEntry;
use App\Models\AuditLog;
use App\Models\FollowUp;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\Program;
use App\Models\Student;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
});

function publishedMeetings(array $w): void
{
    $id = readySchedule($w);
    test()->postJson(scheduleUrl($w, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
}

function activityBody(array $w, array $over = []): array
{
    return array_merge(['name' => 'Proyek Akhir', 'school_id' => $w['school']->id, 'program_id' => $w['program']->id, 'kind' => 'both', 'is_required' => true,
        'meeting_ids' => [Meeting::query()->orderBy('date')->value('id')]], $over);
}

it('hanya admin yang dapat mengelola kegiatan penilaian', function (Role $role, int $status) {
    publishedMeetings($this->world);
    actingAsRole($role);
    test()->getJson('/api/v1/assessment-activities')->assertStatus($status);
    test()->postJson('/api/v1/assessment-activities', activityBody($this->world))->assertStatus($status === 200 ? 201 : $status);
})->with([
    [Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403],
]);

it('membuat kegiatan untuk program pada kesepakatan lengkap', function () {
    publishedMeetings($this->world);
    $this->postJson('/api/v1/assessment-activities', activityBody($this->world))->assertCreated()
        ->assertJsonPath('data.name', 'Proyek Akhir')->assertJsonPath('data.is_required', true)->assertJsonPath('data.meetings_count', 1);
    expect(AuditLog::query()->where('action', 'assessment_activity.created')->count())->toBe(1);
});

it('menolak program di luar kesepakatan lengkap', function () {
    publishedMeetings($this->world);
    $other = Program::factory()->grades(1, 6)->create();
    $this->postJson('/api/v1/assessment-activities', activityBody($this->world, ['program_id' => $other->id]))->assertStatus(422);
});

it('menolak pertemuan di luar program', function () {
    publishedMeetings($this->world);
    $m = Meeting::query()->first();
    $m2 = otherMeeting($this->world['school'], otherGroup($this->world), $this->world['tutor'], '2026-12-02', '09:00:00', '09:35:00');
    $m2->forceFill(['program_id' => Program::factory()->grades(1, 6)->create()->id])->save();
    $this->postJson('/api/v1/assessment-activities', activityBody($this->world, ['meeting_ids' => [$m->id, $m2->id]]))->assertStatus(422);
});

it('menolak kegiatan tanpa pertemuan dan tanpa rentang tanggal', function () {
    publishedMeetings($this->world);
    $this->postJson('/api/v1/assessment-activities', activityBody($this->world, ['meeting_ids' => []]))->assertStatus(422);
    $this->postJson('/api/v1/assessment-activities', activityBody($this->world, ['meeting_ids' => [], 'date_from' => '2026-12-01']))->assertStatus(422);
    $this->postJson('/api/v1/assessment-activities', activityBody($this->world, ['meeting_ids' => [], 'date_from' => '2026-12-10', 'date_to' => '2026-12-01']))->assertStatus(422);
});

it('memakai rentang tanggal untuk menentukan pertemuan', function () {
    publishedMeetings($this->world);
    $range = Meeting::query()->orderBy('date')->pluck('date');
    $r = $this->postJson('/api/v1/assessment-activities', activityBody($this->world, ['meeting_ids' => [], 'date_from' => $range[0]->toDateString(), 'date_to' => $range[1]->toDateString()]))->assertCreated();
    $this->getJson('/api/v1/assessment-activities/'.$r->json('data.id').'/targets')->assertOk()->assertJsonCount(2, 'data');
});

it('menetapkan siswa sasaran dari anggota kelompok aktif pada tanggal pertemuan', function () {
    publishedMeetings($this->world);
    $m = Meeting::query()->orderBy('date')->first();
    $left = GroupMembership::query()->where('learning_group_id', $m->learning_group_id)->first();
    $left->forceFill(['ended_on' => $m->date->subDay()->toDateString()])->save();
    $a = AssessmentActivities::create(activityBody($this->world));
    expect(AssessmentActivities::targetStudents($m))->toHaveCount(2)
        ->and(AssessmentActivities::targetStudents($m)->pluck('id'))->not->toContain($left->student_id);
    $this->getJson("/api/v1/assessment-activities/{$a->id}/targets")->assertOk()->assertJsonCount(2, 'data.0.students');
});

it('mewajibkan kegiatan wajib terisi untuk semua siswa sasaran', function () {
    publishedMeetings($this->world);
    $m = Meeting::query()->orderBy('date')->first();
    $a = AssessmentActivities::create(activityBody($this->world));
    expect(AssessmentActivities::missingRequired($m))->toBe([['activity_id' => $a->id, 'name' => 'Proyek Akhir', 'missing_students' => 3]]);

    foreach (AssessmentActivities::targetStudents($m) as $s) {
        AssessmentEntry::query()->create(['assessment_activity_id' => $a->id, 'meeting_id' => $m->id, 'student_id' => $s->id, 'score' => 80]);
    }
    expect(AssessmentActivities::missingRequired($m))->toBe([]);

    $a2 = AssessmentActivities::create(activityBody($this->world, ['is_required' => false, 'name' => 'Opsional']));
    expect(AssessmentActivities::missingRequired($m))->toBe([]);
    expect($a2->is_required)->toBeFalse();
});

it('tidak menghapus kegiatan dan hanya menonaktifkannya', function () {
    publishedMeetings($this->world);
    $a = AssessmentActivities::create(activityBody($this->world));
    $m = Meeting::query()->first();
    AssessmentEntry::query()->create(['assessment_activity_id' => $a->id, 'meeting_id' => $m->id, 'student_id' => Student::query()->first()->id, 'score' => 70]);

    $this->deleteJson("/api/v1/assessment-activities/{$a->id}")->assertStatus(409)->assertJsonPath('code', 'ACTIVITY_NOT_DELETABLE');
    $this->postJson("/api/v1/assessment-activities/{$a->id}/deactivate")->assertOk()->assertJsonPath('data.is_active', false)->assertJsonPath('data.entries_count', 1);
    $this->postJson("/api/v1/assessment-activities/{$a->id}/activate")->assertOk()->assertJsonPath('data.is_active', true);
    expect(AssessmentActivity::query()->count())->toBe(1);
    expect(AssessmentActivities::missingRequired($m))->not->toBeNull();
});

it('kegiatan nonaktif tidak lagi diwajibkan', function () {
    publishedMeetings($this->world);
    $a = AssessmentActivities::create(activityBody($this->world));
    AssessmentActivities::setActive($a, false);
    expect(AssessmentActivities::missingRequired(Meeting::query()->orderBy('date')->first()))->toBe([]);
});

it('perubahan kegiatan tercatat dan menandai pertemuan perlu ditinjau', function () {
    publishedMeetings($this->world);
    $r = $this->postJson('/api/v1/assessment-activities', activityBody($this->world))->assertCreated();
    expect(FollowUp::query()->where('cause', FollowUpCause::Assessment)->where('status', FollowUpStatus::Open)->count())->toBe(1);

    $this->patchJson('/api/v1/assessment-activities/'.$r->json('data.id'), ['name' => 'Proyek Baru', 'is_required' => false])->assertOk()->assertJsonPath('data.name', 'Proyek Baru');
    expect(AuditLog::query()->where('action', 'assessment_activity.updated')->count())->toBe(1)
        ->and(FollowUp::query()->where('cause', FollowUpCause::Assessment)->count())->toBe(1);
});

it('tidak mengubah sekolah atau program kegiatan', function () {
    publishedMeetings($this->world);
    $a = AssessmentActivities::create(activityBody($this->world));
    $this->patchJson("/api/v1/assessment-activities/{$a->id}", ['school_id' => 99])->assertStatus(422);
});

it('menyaring daftar dan menampilkan halaman', function () {
    publishedMeetings($this->world);
    $a = AssessmentActivities::create(activityBody($this->world));
    AssessmentActivities::setActive($a, false);
    $this->getJson('/api/v1/assessment-activities?status=active')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/assessment-activities?status=inactive')->assertOk()->assertJsonCount(1, 'data');
    $this->withoutVite();
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/admin/kegiatan-penilaian?tab=tambahan')->assertOk()->assertSee('Proyek Akhir')->assertSee('Nonaktif');
});

it('halaman Kegiatan Penilaian: pesan sukses sekali dengan gaya sukses, Pertemuan lengkap dan terdaftar bersaring', function () {
    $this->withoutVite();
    publishedMeetings($this->world);
    $html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $meeting = Meeting::query()->with('group')->orderBy('date')->first();

    $response = $this->withHeaders($html)->post('/admin/kegiatan-penilaian', [
        'name' => 'Proyek Web', 'school_id' => $this->world['school']->id, 'program_id' => $this->world['program']->id,
        'kind' => 'both', 'is_required' => 1, 'meeting_ids' => [$meeting->id],
    ]);
    $response->assertRedirect()->assertSessionHas('status');

    $flash = $this->withHeaders($html)->from('/admin/kegiatan-penilaian?tab=tambahan')->followingRedirects()->post('/admin/kegiatan-penilaian', [
        'name' => 'Proyek Dua', 'school_id' => $this->world['school']->id, 'program_id' => $this->world['program']->id,
        'kind' => 'score', 'is_required' => 0, 'meeting_ids' => [$meeting->id],
    ])->assertOk();
    expect(substr_count($flash->getContent(), 'Kegiatan Proyek Dua dibuat.'))->toBe(1)
        ->and($flash->getContent())->toContain('text-success')
        ->and($flash->getContent())->not->toContain('bg-danger-bg text-danger');

    // Pertemuan berupa kotak centang dengan jam dan kelompok, memuat atribut penyaring sekolah/program.
    $flash->assertSee('type="checkbox" name="meeting_ids[]"', false)
        ->assertSee('data-school="'.$meeting->school_id.'"', false)
        ->assertSee(substr($meeting->starts_at, 0, 5).'–'.substr($meeting->ends_at, 0, 5), false)
        ->assertSee('ubah-kegiatan-', false);
});

it('daftar kegiatan menampilkan isi catatan lewat disclosure', function () {
    $this->withoutVite();
    publishedMeetings($this->world);
    $html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $meeting = Meeting::query()->orderBy('date')->first();
    $activity = AssessmentActivities::create(activityBody($this->world, ['meeting_ids' => [$meeting->id]]));
    $student = Student::factory()->create(['name' => 'Siti Aminah']);
    AssessmentEntry::query()->create(['assessment_activity_id' => $activity->id, 'meeting_id' => $meeting->id, 'student_id' => $student->id, 'score' => 88]);

    $this->withHeaders($html)->get('/admin/kegiatan-penilaian?tab=tambahan')->assertOk()
        ->assertSee('1 catatan')->assertSee('Siti Aminah')->assertSee('Nilai 88');
});
