<?php

use App\Domain\Calendar\SchoolHours;
use App\Enums\DeviceSource;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupDivisionStatus;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Enums\ScheduleStatus;
use App\Enums\Semester;
use App\Models\GroupDivision;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\Program;
use App\Models\Schedule;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolCooperation;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Tutor;
use App\Models\User;

/*
 * Fungsi bantu test penjadwalan (AD-07, AD-08, AD-15), dimuat oleh tests/Pest.php.
 */

/**
 * Sekolah dengan semua prasyarat: kerja sama 13 Jul–18 Des (komputer sekolah), jam sekolah Senin–Jumat 07.00–12.00,
 * kelompok Final berisi 3 siswa, dan kesepakatan Lengkap (13 Jul–18 Des) dengan satu baris Senin 07.30.
 *
 * @return array<string, mixed>
 */
function scheduleWorld(?School $school = null): array
{
    $school ??= School::factory()->create(['name' => 'SD Negeri 2 Depok']);
    SchoolCooperation::factory()->for($school)->schoolComputer()->create(['academic_year' => '2026/2027', 'start_date' => '2026-07-13', 'end_date' => '2026-12-18']);
    $agreement = ScheduleAgreement::factory()->for($school)->filled()->create();
    SchoolHours::replace($school, '2026/2027', Semester::Odd, collect(range(1, 5))->map(fn ($d) => ['weekday' => $d, 'starts_at' => '07.00', 'ends_at' => '12.00'])->all());

    $class = SchoolClass::factory()->for($school)->create(['name' => '4A', 'grade' => 4, 'academic_year' => '2026/2027']);
    $division = GroupDivision::factory()->for($school)->create(['status' => GroupDivisionStatus::Final, 'finalized_on' => '2026-07-13']);
    $division->classes()->attach($class->id);
    $group = LearningGroup::query()->create(['group_division_id' => $division->id, 'name' => 'Kelompok A']);

    foreach (range(1, 3) as $i) {
        $student = Student::factory()->create();
        StudentEnrollment::factory()->for($school)->for($class, 'schoolClass')->for($student)
            ->create(['academic_year' => '2026/2027', 'started_on' => '2026-07-13', 'status' => EnrollmentStatus::Validated]);
        GroupMembership::query()->create(['learning_group_id' => $group->id, 'student_id' => $student->id, 'effective_from' => '2026-07-13']);
    }

    $program = Program::query()->firstWhere('code', 'TIK-DASAR') ?? Program::factory()->grades(1, 4)->create(['code' => 'TIK-DASAR']);
    $row = addAgreementRow($agreement, $group, $program, 1, '07:30:00');

    return [
        'school' => $school, 'agreement' => $agreement, 'row' => $row, 'group' => $group, 'program' => $program,
        'tutor' => Tutor::factory()->create(['name' => 'Rizky Pratama']),
        'tutor2' => Tutor::factory()->create(['name' => 'Nadia Putri']),
    ];
}

function addAgreementRow(ScheduleAgreement $agreement, LearningGroup $group, Program $program, int $weekday, string $startsAt): ScheduleAgreementRow
{
    return ScheduleAgreementRow::query()->create([
        'schedule_agreement_id' => $agreement->id, 'program_id' => $program->id, 'learning_group_id' => $group->id,
        'weekday' => $weekday, 'starts_at' => $startsAt,
    ]);
}

function scheduleUrl(array $w, ?int $scheduleId = null, string $suffix = ''): string
{
    return "/api/v1/schools/{$w['school']->id}/schedules".($scheduleId ? "/{$scheduleId}" : '').$suffix;
}

/**
 * @return array<string, mixed>
 */
function createSchedule(array $w): array
{
    return test()->postJson(scheduleUrl($w), ['schedule_agreement_id' => $w['agreement']->id])->assertCreated()->json('data');
}

/**
 * Tunjuk tentor untuk satu baris (bawaan: tentor utama dengan dasar koordinasi) dan kembalikan data jadwal.
 *
 * @return array<string, mixed>
 */
function assignRow(array $w, int $scheduleId, array $overrides = [], ?ScheduleAgreementRow $row = null): array
{
    $payload = ['tutor_id' => $w['tutor']->id, 'coordination_notes' => [$w['tutor']->id => 'Dikonfirmasi lewat telepon 24 Nov.'], ...$overrides];

    return test()->putJson(scheduleUrl($w, $scheduleId, '/rows/'.($row ?? $w['row'])->id), $payload)->assertOk()->json('data');
}

/**
 * Jadwal baru dengan baris utama sudah diberi tentor.
 *
 * @return array<string, mixed>
 */
function assignedSchedule(array $w, array $overrides = []): array
{
    return assignRow($w, createSchedule($w)['id'], $overrides);
}

function checkOf(array $data, string $key, int $meeting = 0): array
{
    return collect($data['meetings'][$meeting]['checks'])->firstWhere('key', $key);
}

function refreshSchedule(array $w, int $id): array
{
    return test()->getJson(scheduleUrl($w, $id))->assertOk()->json('data');
}

/**
 * Pertemuan lain (jadwal lain) pada sekolah, kelompok, dan tentor tertentu.
 */
function otherMeeting(School $school, LearningGroup $group, Tutor $tutor, string $date, string $start, string $end, MeetingStatus $status = MeetingStatus::Published): Meeting
{
    $agreement = ScheduleAgreement::factory()->for($school)->create();
    $schedule = Schedule::query()->create([
        'school_id' => $school->id, 'schedule_agreement_id' => $agreement->id, 'academic_year' => '2026/2027',
        'semester' => Semester::Odd, 'status' => ScheduleStatus::Published,
    ]);
    $meeting = Meeting::query()->create([
        'schedule_id' => $schedule->id, 'school_id' => $school->id, 'program_id' => Program::query()->value('id'),
        'learning_group_id' => $group->id, 'date' => $date, 'starts_at' => $start, 'ends_at' => $end, 'status' => $status,
    ]);
    MeetingTutor::query()->create(['meeting_id' => $meeting->id, 'tutor_id' => $tutor->id, 'is_valid_assignment' => true]);

    return $meeting;
}

function otherGroup(array $w, string $name = 'Kelompok B'): LearningGroup
{
    return LearningGroup::query()->create(['group_division_id' => $w['group']->group_division_id, 'name' => $name]);
}

/**
 * Jadwal Siap Terbit dengan satu baris Senin 07.30 (3 Pertemuan). $laptop: sekolah memakai Laptop Edukom.
 */
function readySchedule(array $w, bool $laptop = false): int
{
    if ($laptop) {
        $w['school']->cooperations()->update(['device_source' => DeviceSource::EdukomLaptop->value]);
    }
    $id = assignedSchedule($w)['id'];
    test()->postJson(scheduleUrl($w, $id, '/complete'))->assertOk();

    return $id;
}

function tutorAccount(Tutor $tutor): User
{
    $user = User::factory()->create(['role' => Role::Tentor]);
    $tutor->forceFill(['user_id' => $user->id])->save();

    return $user;
}
