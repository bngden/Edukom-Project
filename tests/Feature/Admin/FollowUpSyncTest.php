<?php

use App\Domain\Calendar\NonEffectiveDates;
use App\Domain\FollowUp\FollowUpSync;
use App\Enums\EnrollmentStatus;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\Role;
use App\Models\FollowUp;
use App\Models\GroupDivision;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\ReplacementCase;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->scheduleId = $id;
});

function openOf(FollowUpType $type)
{
    return FollowUp::query()->where('type', $type)->where('status', FollowUpStatus::Open)->get();
}

it('siswa Belum Ditempatkan masuk daftar dan selesai otomatis setelah ditempatkan (AC-AD-15.1)', function () {
    $w = $this->world;
    $division = GroupDivision::query()->firstOrFail();
    $student = Student::factory()->create();
    StudentEnrollment::factory()->for($w['school'])->for($division->classes()->first(), 'schoolClass')->for($student)
        ->create(['academic_year' => '2026/2027', 'started_on' => '2026-11-20', 'status' => EnrollmentStatus::Validated]);

    FollowUpSync::run();
    $item = openOf(FollowUpType::UnplacedStudents)->sole();
    expect($item->school_id)->toBe($w['school']->id)->and($item->reason)->toContain('1 siswa Belum Ditempatkan')->and($item->source_type)->toBe('group_division');

    GroupMembership::query()->create(['learning_group_id' => $w['group']->id, 'student_id' => $student->id, 'effective_from' => '2026-11-20']);
    FollowUpSync::run();

    expect(openOf(FollowUpType::UnplacedStudents))->toHaveCount(0)
        ->and(FollowUp::query()->where('type', FollowUpType::UnplacedStudents)->sole()->resolved_automatically)->toBeTrue();
});

it('target Pertemuan belum terpenuhi masuk daftar tanpa menggandakan butir (AC-AD-15.1)', function () {
    FollowUpSync::run();
    FollowUpSync::run();

    $item = openOf(FollowUpType::TargetUnmet)->sole();
    expect($item->schedule_id)->toBe($this->scheduleId)->and($item->reason)->toContain('belum mencapai target');
});

it('pengingat tanggal tidak efektif muncul menjelang tanggal bila ada Pertemuan Terbit, dan selesai saat dihapus', function () {
    $date = NonEffectiveDates::create($this->world['school'], ['description' => 'Ujian sekolah', 'starts_on' => '2026-11-30', 'ends_on' => '2026-11-30', 'source' => 'Surat sekolah', 'scope' => 'whole_school', 'all_day' => true]);
    FollowUpSync::run();
    $item = openOf(FollowUpType::DateReminder)->sole();
    expect($item->source_id)->toBe($date->id)->and($item->reason)->toContain('Ujian sekolah');

    NonEffectiveDates::delete($date);
    FollowUpSync::run();
    expect(openOf(FollowUpType::DateReminder))->toHaveCount(0);
});

it('Kasus Penggantian terbuka masuk daftar dan selesai saat ditangani', function () {
    $meeting = Meeting::query()->firstOrFail();
    $case = ReplacementCase::query()->create(['meeting_id' => $meeting->id, 'original_tutor_id' => $this->world['tutor']->id, 'cause' => ReplacementCause::Leave, 'status' => ReplacementStatus::WaitingAdmin]);
    FollowUpSync::run();
    $item = openOf(FollowUpType::ReplacementCase)->sole();
    expect($item->source_id)->toBe($case->id)->and($item->meeting_id)->toBe($meeting->id);

    $case->update(['status' => ReplacementStatus::Approved]);
    FollowUpSync::run();
    expect(openOf(FollowUpType::ReplacementCase))->toHaveCount(0);
});

it('butir baru dapat disaring menurut jenis dan ditandai selesai dengan catatan, tanpa mengubah jadwal', function () {
    FollowUpSync::run();
    $before = Meeting::query()->orderBy('id')->get(['id', 'status', 'date'])->toArray();
    $item = openOf(FollowUpType::TargetUnmet)->sole();

    $this->getJson('/api/v1/follow-ups?type=target_unmet')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.type_label', 'Target Pertemuan Belum Terpenuhi');
    $this->postJson("/api/v1/follow-ups/{$item->id}/resolve", ['note' => 'Ditambah di semester berikutnya'])->assertOk()->assertJsonPath('data.status', 'resolved');
    expect(Meeting::query()->orderBy('id')->get(['id', 'status', 'date'])->toArray())->toBe($before);
});

it('sinkronisasi lewat API hanya untuk Admin', function (Role $role, int $status) {
    actingAsRole($role);
    $this->postJson('/api/v1/follow-ups/sync')->assertStatus($status);
})->with([[Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403]]);
