<?php

use App\Domain\Program\ProgramAssignments;
use App\Enums\EnrollmentStatus;
use App\Enums\ProgramAssignmentStatus;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\AuditLog;
use App\Models\Program;
use App\Models\ProgramAssignment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
});

it('admin menambah program dan kodenya wajib unik', function () {
    actingAsRole(Role::Admin);
    $payload = ['code' => 'PRG-001', 'name' => 'Dasar Komputer', 'min_grade' => 1, 'max_grade' => 6, 'planned_meetings' => 16];

    $this->postJson('/api/v1/programs', $payload)
        ->assertCreated()
        ->assertJsonPath('data.code', 'PRG-001')
        ->assertJsonPath('data.grade_label', 'Kelas 1–6');

    $this->postJson('/api/v1/programs', $payload)
        ->assertStatus(422)
        ->assertJsonPath('errors.code.0', 'Kode program sudah dipakai.');

    expect(AuditLog::query()->where('action', 'program.created')->exists())->toBeTrue();
});

it('menolak tingkat minimum lebih besar daripada maksimum', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/programs', ['code' => 'PRG-002', 'name' => 'Lanjutan', 'min_grade' => 5, 'max_grade' => 2, 'planned_meetings' => 12])
        ->assertStatus(422)
        ->assertJsonPath('errors.min_grade.0', 'Tingkat minimum tidak boleh lebih besar daripada tingkat maksimum.');
});

it('jumlah pertemuan wajib bilangan bulat positif', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/programs', ['code' => 'PRG-003', 'name' => 'Uji', 'min_grade' => 1, 'max_grade' => 2, 'planned_meetings' => 0])
        ->assertStatus(422);
});

it('program yang sudah dipakai tidak dapat dihapus, hanya dinonaktifkan', function () {
    actingAsRole(Role::Admin);

    $unused = Program::factory()->create();
    $this->deleteJson("/api/v1/programs/{$unused->id}")->assertNoContent();

    $used = Program::factory()->create();
    ProgramAssignment::factory()->for($used)->create();

    $this->deleteJson("/api/v1/programs/{$used->id}")
        ->assertStatus(409)
        ->assertJsonPath('code', 'REFERENCE_IN_USE');

    $this->postJson("/api/v1/programs/{$used->id}/deactivate", ['reason' => 'Tidak dipakai lagi.'])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);
});

it('program nonaktif tidak dapat ditetapkan', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $program = Program::factory()->inactive()->create();

    $this->postJson("/api/v1/schools/{$school->id}/program-assignments", [
        'program_id' => $program->id, 'academic_year' => '2026/2027', 'semester' => Semester::Odd->value,
    ])->assertStatus(409)->assertJsonPath('code', 'PROGRAM_INACTIVE');
});

it('sekolah nonaktif tidak dapat dipilih pada penetapan program baru', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->inactive()->create();
    $program = Program::factory()->create();

    $this->postJson("/api/v1/schools/{$school->id}/program-assignments", [
        'program_id' => $program->id, 'academic_year' => '2026/2027', 'semester' => Semester::Odd->value,
    ])->assertStatus(409)->assertJsonPath('code', 'SCHOOL_INACTIVE');

    expect(ProgramAssignment::query()->count())->toBe(0);
});

it('menetapkan program beserta cakupan kelas', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $program = Program::factory()->grades(4, 6)->create();
    $class = SchoolClass::factory()->for($school)->create(['grade' => 4, 'academic_year' => '2026/2027']);

    $this->postJson("/api/v1/schools/{$school->id}/program-assignments", [
        'program_id' => $program->id, 'academic_year' => '2026/2027', 'semester' => Semester::Odd->value,
        'class_ids' => [$class->id], 'effective_from' => '2026-07-13', 'coordination_note' => 'Disepakati.',
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'ready')
        ->assertJsonPath('data.can_be_scheduled', true);

    expect(AuditLog::query()->where('action', 'program_assignment.created')->exists())->toBeTrue();
});

it('penetapan tanpa kelas berstatus belum lengkap dan tidak dapat dijadwalkan', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $program = Program::factory()->create();

    $this->postJson("/api/v1/schools/{$school->id}/program-assignments", [
        'program_id' => $program->id, 'academic_year' => '2026/2027', 'semester' => Semester::Odd->value,
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'incomplete')
        ->assertJsonPath('data.can_be_scheduled', false);
});

it('menolak kelas di luar tingkat sasaran program', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $program = Program::factory()->grades(4, 6)->create();
    $class = SchoolClass::factory()->for($school)->create(['name' => '2A', 'grade' => 2, 'academic_year' => '2026/2027']);

    $this->postJson("/api/v1/schools/{$school->id}/program-assignments", [
        'program_id' => $program->id, 'academic_year' => '2026/2027', 'semester' => Semester::Odd->value,
        'class_ids' => [$class->id],
    ])->assertStatus(422)->assertJsonPath('errors.class_ids.0', 'Tingkat kelas harus berada dalam tingkat sasaran program.');
});

it('menolak kelas milik sekolah atau tahun ajaran lain', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $program = Program::factory()->create();
    $otherClass = SchoolClass::factory()->create();

    $this->postJson("/api/v1/schools/{$school->id}/program-assignments", [
        'program_id' => $program->id, 'academic_year' => '2026/2027', 'semester' => Semester::Odd->value,
        'class_ids' => [$otherClass->id],
    ])->assertStatus(422);
});

it('menolak penetapan ganda untuk program, sekolah, dan semester yang sama', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $program = Program::factory()->create();
    $payload = ['program_id' => $program->id, 'academic_year' => '2026/2027', 'semester' => Semester::Odd->value];

    $this->postJson("/api/v1/schools/{$school->id}/program-assignments", $payload)->assertCreated();
    $this->postJson("/api/v1/schools/{$school->id}/program-assignments", $payload)
        ->assertStatus(409)
        ->assertJsonPath('code', 'ASSIGNMENT_EXISTS');
});

it('perubahan cakupan menutup kelas lama tanpa menghapus riwayatnya', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $program = Program::factory()->grades(1, 6)->create();
    $a = SchoolClass::factory()->for($school)->create(['name' => '4A', 'grade' => 4, 'academic_year' => '2026/2027']);
    $b = SchoolClass::factory()->for($school)->create(['name' => '4B', 'grade' => 4, 'academic_year' => '2026/2027']);

    $id = $this->postJson("/api/v1/schools/{$school->id}/program-assignments", [
        'program_id' => $program->id, 'academic_year' => '2026/2027', 'semester' => Semester::Odd->value,
        'class_ids' => [$a->id, $b->id], 'effective_from' => '2026-07-13',
    ])->assertCreated()->json('data.id');

    // Kelas 4B dikeluarkan sejak 1 Sep; cakupan sebelum tanggal itu tidak berubah.
    $this->postJson("/api/v1/schools/{$school->id}/program-assignments/{$id}/coverage", [
        'class_ids' => [$a->id], 'effective_from' => '2026-09-01', 'reason' => 'Kelas 4B pindah program.',
    ])->assertOk();

    $assignment = ProgramAssignment::with('coverage.schoolClass')->findOrFail($id);

    expect($assignment->classesOn(CarbonImmutable::parse('2026-08-01'))->pluck('name')->sort()->values()->all())->toBe(['4A', '4B']);
    expect($assignment->classesOn(CarbonImmutable::parse('2026-09-01'))->pluck('name')->all())->toBe(['4A']);
    expect($assignment->coverage)->toHaveCount(2);
    expect(AuditLog::query()->where('action', 'program_assignment.coverage_changed')->exists())->toBeTrue();
});

it('menghitung peserta dari kelas tercakup dan tidak menghitung siswa dua kali', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $program = Program::factory()->grades(1, 6)->create();
    $a = SchoolClass::factory()->for($school)->create(['name' => '4A', 'grade' => 4, 'academic_year' => '2026/2027']);
    $b = SchoolClass::factory()->for($school)->create(['name' => '4B', 'grade' => 4, 'academic_year' => '2026/2027']);

    foreach ([$a, $a, $b] as $class) {
        StudentEnrollment::factory()->for($school)->for($class, 'schoolClass')->for(Student::factory())
            ->create(['academic_year' => '2026/2027', 'started_on' => '2026-07-13', 'status' => EnrollmentStatus::Validated]);
    }

    // Siswa yang masih menunggu validasi tidak dihitung sebagai peserta.
    StudentEnrollment::factory()->for($school)->for($a, 'schoolClass')->for(Student::factory())
        ->create(['academic_year' => '2026/2027', 'started_on' => '2026-07-13', 'status' => EnrollmentStatus::PendingValidation]);

    $assignment = ProgramAssignment::factory()->for($school)->for($program)->create(['academic_year' => '2026/2027']);
    $assignment->coverage()->createMany([
        ['school_class_id' => $a->id, 'effective_from' => '2026-07-13'],
        ['school_class_id' => $b->id, 'effective_from' => '2026-07-13'],
    ]);
    $assignment->load('coverage.schoolClass');

    expect(ProgramAssignments::participantCountOn($assignment, CarbonImmutable::parse('2026-09-01')))->toBe(3);
});

it('peserta dihitung menurut tanggal yang dinilai', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $program = Program::factory()->grades(1, 6)->create();
    $class = SchoolClass::factory()->for($school)->create(['grade' => 4, 'academic_year' => '2026/2027']);

    StudentEnrollment::factory()->for($school)->for($class, 'schoolClass')->for(Student::factory())
        ->create(['academic_year' => '2026/2027', 'started_on' => '2027-01-05']);

    $assignment = ProgramAssignment::factory()->for($school)->for($program)->create(['academic_year' => '2026/2027']);
    $assignment->coverage()->create(['school_class_id' => $class->id, 'effective_from' => '2026-07-13']);
    $assignment->load('coverage.schoolClass');

    expect(ProgramAssignments::participantCountOn($assignment, CarbonImmutable::parse('2026-09-01')))->toBe(0);
    expect(ProgramAssignments::participantCountOn($assignment, CarbonImmutable::parse('2027-02-01')))->toBe(1);
});

it('status penetapan dihitung dari cakupan pada tanggal tertentu', function () {
    $school = School::factory()->create();
    $program = Program::factory()->grades(1, 6)->create();
    $class = SchoolClass::factory()->for($school)->create(['grade' => 4, 'academic_year' => '2026/2027']);

    $assignment = ProgramAssignment::factory()->for($school)->for($program)->create(['academic_year' => '2026/2027']);
    $assignment->coverage()->create(['school_class_id' => $class->id, 'effective_from' => '2026-09-01']);
    $assignment->load('coverage.schoolClass');

    expect($assignment->status(CarbonImmutable::parse('2026-08-01')))->toBe(ProgramAssignmentStatus::Incomplete);
    expect($assignment->status(CarbonImmutable::parse('2026-09-01')))->toBe(ProgramAssignmentStatus::Ready);
});

it('owner melihat program tetapi tidak mengubahnya', function () {
    actingAsRole(Role::Owner);
    $program = Program::factory()->create();

    $this->getJson('/api/v1/programs')->assertOk();
    $this->postJson('/api/v1/programs', ['code' => 'X', 'name' => 'Uji', 'min_grade' => 1, 'max_grade' => 2, 'planned_meetings' => 5])
        ->assertForbidden();
    $this->deleteJson("/api/v1/programs/{$program->id}")->assertForbidden();
});

it('peran selain owner dan admin tidak dapat melihat program', function (Role $role) {
    actingAsRole($role);

    $this->getJson('/api/v1/programs')->assertForbidden();
})->with('all_roles_except_owner_admin');

it('tamu menerima 401', function () {
    $this->getJson('/api/v1/programs')->assertUnauthorized();
});
