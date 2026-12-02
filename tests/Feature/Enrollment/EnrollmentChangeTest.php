<?php

use App\Domain\Enrollment\EnrollmentChanges;
use App\Domain\Enrollment\StudentEnrollments;
use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
    $this->school = School::factory()->create();
    $this->a = SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'grade' => 4, 'academic_year' => '2026/2027']);
    $this->b = SchoolClass::factory()->for($this->school)->create(['name' => '4B', 'grade' => 4, 'academic_year' => '2026/2027']);
    $this->enrollment = StudentEnrollment::factory()
        ->for($this->school)
        ->for($this->a, 'schoolClass')
        ->for(Student::factory()->named('Rizky Pratama'))
        ->create(['academic_year' => '2026/2027', 'started_on' => '2026-07-13']);
});

it('memindahkan siswa ke kelas lain dengan sumber konfirmasi wajib', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/transfer", [
        'to_class_id' => $this->b->id, 'effective_from' => '2026-09-01',
    ])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_ERROR');

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/transfer", [
        'to_class_id' => $this->b->id, 'effective_from' => '2026-09-01',
        'confirmation_source' => 'Surat sekolah no. 20/IX/2026',
    ])->assertCreated()->assertJsonPath('data.type_label', 'Pindah Kelas');

    expect($this->enrollment->refresh()->school_class_id)->toBe($this->b->id);
    expect(AuditLog::query()->where('action', 'student_enrollment.class_transferred')->exists())->toBeTrue();
});

it('menolak kelas tujuan dari sekolah atau tahun ajaran lain', function () {
    actingAsRole(Role::Admin);
    $other = SchoolClass::factory()->create();

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/transfer", [
        'to_class_id' => $other->id, 'effective_from' => '2026-09-01', 'confirmation_source' => 'Surat sekolah',
    ])->assertStatus(422)->assertJsonPath('errors.to_class_id.0', 'Pilih kelas milik sekolah dan tahun ajaran yang sama.');
});

it('menolak pindah ke kelas yang sama', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/transfer", [
        'to_class_id' => $this->a->id, 'effective_from' => '2026-09-01', 'confirmation_source' => 'Surat sekolah',
    ])->assertStatus(409);
});

it('mencatat siswa keluar dengan alasan dan sumber konfirmasi wajib', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/withdraw", [
        'effective_from' => '2026-12-20', 'confirmation_source' => 'Surat sekolah',
    ])->assertStatus(422)->assertJsonPath('errors.reason.0', 'Alasan wajib diisi.');

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/withdraw", [
        'effective_from' => '2026-12-20', 'reason' => 'Pindah sekolah', 'confirmation_source' => 'Surat sekolah no. 30/XII/2026',
    ])->assertCreated()->assertJsonPath('data.type_label', 'Keluar');

    $enrollment = $this->enrollment->refresh();
    expect($enrollment->status)->toBe(EnrollmentStatus::Withdrawn);
    expect($enrollment->withdrawn_on->toDateString())->toBe('2026-12-20');
    expect(AuditLog::query()->where('action', 'student_enrollment.withdrawn')->exists())->toBeTrue();
});

it('siswa yang keluar tidak lagi muncul sejak tanggal berlakunya', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/withdraw", [
        'effective_from' => '2026-12-20', 'reason' => 'Pindah sekolah', 'confirmation_source' => 'Surat sekolah',
    ])->assertCreated();

    // Catatan sebelum tanggal berlaku tetap utuh (AC-ADM-02.14).
    expect(StudentEnrollments::activeOn($this->a, CarbonImmutable::parse('2026-09-01')))->toHaveCount(1);
    expect(StudentEnrollments::activeOn($this->a, CarbonImmutable::parse('2027-01-10')))->toHaveCount(0);
});

it('menolak dua perubahan dengan tanggal berlaku yang sama', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/transfer", [
        'to_class_id' => $this->b->id, 'effective_from' => '2026-09-01', 'confirmation_source' => 'Surat sekolah',
    ])->assertCreated();

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/transfer", [
        'to_class_id' => $this->a->id, 'effective_from' => '2026-09-01', 'confirmation_source' => 'Surat sekolah',
    ])->assertStatus(409)->assertJsonPath('code', 'ENROLLMENT_CHANGE_EXISTS');
});

it('menolak tanggal berlaku sebelum tanggal mulai ikut', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/withdraw", [
        'effective_from' => '2026-07-01', 'reason' => 'Pindah', 'confirmation_source' => 'Surat sekolah',
    ])->assertStatus(422);
});

it('mengaktifkan kembali siswa pada keikutsertaan yang sama tanpa membuat yang baru', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/withdraw", [
        'effective_from' => '2026-12-20', 'reason' => 'Izin keluarga', 'confirmation_source' => 'Surat sekolah',
    ])->assertCreated();

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/reactivate", [
        'effective_from' => '2027-01-05', 'confirmation_source' => 'Surat sekolah no. 2/I/2027',
    ])->assertCreated()->assertJsonPath('data.type_label', 'Kembali Ikut');

    $enrollment = $this->enrollment->refresh();
    expect($enrollment->status)->toBe(EnrollmentStatus::Validated);
    expect($enrollment->withdrawn_on)->toBeNull();
    // Keikutsertaan tetap satu (AC-ADM-02.17).
    expect(StudentEnrollment::query()->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'student_enrollment.reactivated')->exists())->toBeTrue();
});

it('menyimpan setiap periode aktif sebagai riwayat', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/withdraw", [
        'effective_from' => '2026-12-20', 'reason' => 'Izin keluarga', 'confirmation_source' => 'Surat',
    ])->assertCreated();
    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/reactivate", [
        'effective_from' => '2027-01-05', 'confirmation_source' => 'Surat',
    ])->assertCreated();

    $periods = EnrollmentChanges::periodsFor($this->enrollment->refresh());

    expect($periods)->toHaveCount(2);
    expect($periods[0])->toBe(['started_on' => '2026-07-13', 'ended_on' => '2026-12-20']);
    expect($periods[1])->toBe(['started_on' => '2027-01-05', 'ended_on' => null]);
});

it('menolak aktifkan kembali siswa yang belum keluar', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/reactivate", [
        'effective_from' => '2027-01-05', 'confirmation_source' => 'Surat sekolah',
    ])->assertStatus(409);
});

it('menolak pindah kelas untuk siswa yang sudah keluar', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/withdraw", [
        'effective_from' => '2026-12-20', 'reason' => 'Pindah', 'confirmation_source' => 'Surat',
    ])->assertCreated();

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/transfer", [
        'to_class_id' => $this->b->id, 'effective_from' => '2027-01-05', 'confirmation_source' => 'Surat',
    ])->assertStatus(409);
});

it('riwayat memuat perubahan dan periode aktif', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/transfer", [
        'to_class_id' => $this->b->id, 'effective_from' => '2026-09-01', 'confirmation_source' => 'Surat sekolah',
    ])->assertCreated();

    $this->getJson("/api/v1/student-enrollments/{$this->enrollment->id}/history")
        ->assertOk()
        ->assertJsonPath('data.changes.0.type', 'class_transfer')
        ->assertJsonPath('data.changes.0.from_class', '4A')
        ->assertJsonPath('data.changes.0.to_class', '4B')
        ->assertJsonCount(1, 'data.periods');
});

it('owner tidak dapat mengubah keikutsertaan', function () {
    actingAsRole(Role::Owner);

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/transfer", [
        'to_class_id' => $this->b->id, 'effective_from' => '2026-09-01', 'confirmation_source' => 'Surat',
    ])->assertForbidden();

    $this->postJson("/api/v1/student-enrollments/{$this->enrollment->id}/withdraw", [
        'effective_from' => '2026-12-20', 'reason' => 'X', 'confirmation_source' => 'Surat',
    ])->assertForbidden();
});

it('peran selain owner dan admin tidak dapat melihat riwayat', function (Role $role) {
    actingAsRole($role);

    $this->getJson("/api/v1/student-enrollments/{$this->enrollment->id}/history")->assertForbidden();
})->with('all_roles_except_owner_admin');
