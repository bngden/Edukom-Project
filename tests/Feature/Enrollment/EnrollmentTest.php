<?php

use App\Domain\Enrollment\StudentEnrollments;
use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\EnrollmentForm;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
    $this->school = School::factory()->create();
});

// --- Kelas (AC-ADM-02.3) ---

it('admin menambah kelas dan namanya unik per sekolah dan tahun ajaran', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/schools/{$this->school->id}/classes", ['academic_year' => '2026/2027', 'name' => '4A', 'grade' => 4])
        ->assertCreated()
        ->assertJsonPath('data.name', '4A')
        ->assertJsonPath('data.grade_label', 'Kelas 4');

    $this->postJson("/api/v1/schools/{$this->school->id}/classes", ['academic_year' => '2026/2027', 'name' => '4A', 'grade' => 4])
        ->assertStatus(409)
        ->assertJsonPath('code', 'CLASS_NAME_TAKEN');

    expect(AuditLog::query()->where('action', 'school_class.created')->exists())->toBeTrue();
});

it('nama kelas tidak membedakan huruf besar kecil dan spasi berlebih', function () {
    actingAsRole(Role::Admin);
    SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'academic_year' => '2026/2027']);

    // Spasi berlebih dirapatkan lalu dibandingkan; collation *_ci menangani huruf besar/kecil.
    $this->postJson("/api/v1/schools/{$this->school->id}/classes", ['academic_year' => '2026/2027', 'name' => '  4a  ', 'grade' => 4])
        ->assertStatus(409);
});

it('kelas dengan nama sama boleh ada di tahun ajaran berbeda', function () {
    actingAsRole(Role::Admin);
    SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'academic_year' => '2026/2027']);

    $this->postJson("/api/v1/schools/{$this->school->id}/classes", ['academic_year' => '2027/2028', 'name' => '4A', 'grade' => 4])
        ->assertCreated();
});

it('tingkat kelas harus 1 sampai 6', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/schools/{$this->school->id}/classes", ['academic_year' => '2026/2027', 'name' => '7A', 'grade' => 7])
        ->assertStatus(422)
        ->assertJsonPath('errors.grade.0', 'Tingkat harus antara 1 dan 6.');
});

it('kelas yang sudah punya siswa tidak dapat dihapus', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create();

    $this->deleteJson("/api/v1/schools/{$this->school->id}/classes/{$class->id}")->assertNoContent();

    $used = SchoolClass::factory()->for($this->school)->create();
    StudentEnrollment::factory()->for($this->school)->for($used, 'schoolClass')->create();

    $this->deleteJson("/api/v1/schools/{$this->school->id}/classes/{$used->id}")
        ->assertStatus(409)
        ->assertJsonPath('code', 'REFERENCE_IN_USE');
});

it('kelas milik sekolah lain tidak dapat diakses lewat sekolah ini', function () {
    actingAsRole(Role::Admin);
    $otherClass = SchoolClass::factory()->create();

    $this->patchJson("/api/v1/schools/{$this->school->id}/classes/{$otherClass->id}", ['name' => '5A'])
        ->assertNotFound();
});

it('sekolah nonaktif tidak dapat dipilih pada kelas dan formulir baru', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);
    $this->school->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();

    $this->postJson("/api/v1/schools/{$this->school->id}/classes", ['academic_year' => '2026/2027', 'name' => '5A', 'grade' => 5])
        ->assertStatus(409)
        ->assertJsonPath('code', 'SCHOOL_INACTIVE');

    $this->postJson("/api/v1/schools/{$this->school->id}/enrollment-forms", [
        'academic_year' => '2026/2027',
        'received_at' => '2026-07-01',
        'class_ids' => [$class->id],
        'reference' => 'Surat No. 12/SD/2026',
    ])->assertStatus(409)->assertJsonPath('code', 'SCHOOL_INACTIVE');

    expect(SchoolClass::query()->count())->toBe(1);
    expect(EnrollmentForm::query()->count())->toBe(0);
});

// --- Formulir peserta (AC-ADM-02.1, 02.2, 02.16) ---

it('formulir wajib memuat berkas atau referensi', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    $this->postJson("/api/v1/schools/{$this->school->id}/enrollment-forms", [
        'academic_year' => '2026/2027',
        'received_at' => '2026-07-01',
        'class_ids' => [$class->id],
    ])->assertStatus(422)->assertJsonPath('errors.reference.0', 'Isi referensi formulir bila berkas tidak diunggah.');

    $this->postJson("/api/v1/schools/{$this->school->id}/enrollment-forms", [
        'academic_year' => '2026/2027',
        'received_at' => '2026-07-01',
        'class_ids' => [$class->id],
        'reference' => 'Surat sekolah no. 12/VII/2026',
    ])->assertCreated()->assertJsonPath('data.reference', 'Surat sekolah no. 12/VII/2026');
});

it('formulir menerima unggahan berkas', function () {
    Storage::fake();
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    $this->post("/api/v1/schools/{$this->school->id}/enrollment-forms", [
        'academic_year' => '2026/2027',
        'received_at' => '2026-07-01',
        'class_ids' => [$class->id],
        'form_file' => UploadedFile::fake()->create('formulir.pdf', 80, 'application/pdf'),
    ], spaHeaders())->assertCreated()->assertJsonPath('data.has_file', true);

    expect(EnrollmentForm::query()->whereNotNull('file_path')->exists())->toBeTrue();
});

it('formulir perbaikan tidak menghapus formulir lama dan menyebut kelas yang hilang', function () {
    actingAsRole(Role::Admin);
    $a = SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'academic_year' => '2026/2027']);
    $b = SchoolClass::factory()->for($this->school)->create(['name' => '4B', 'academic_year' => '2026/2027']);

    $old = $this->postJson("/api/v1/schools/{$this->school->id}/enrollment-forms", [
        'academic_year' => '2026/2027', 'received_at' => '2026-07-01',
        'class_ids' => [$a->id, $b->id], 'reference' => 'Surat awal',
    ])->assertCreated()->json('data.id');

    // Perbaikan: kelas 4B dikeluarkan.
    $this->postJson("/api/v1/schools/{$this->school->id}/enrollment-forms", [
        'academic_year' => '2026/2027', 'received_at' => '2026-08-15',
        'class_ids' => [$a->id], 'reference' => 'Surat perbaikan', 'supersedes_id' => $old,
    ])->assertCreated()
        ->assertJsonPath('data.is_correction', true)
        ->assertJsonPath('meta.removed_classes.0.name', '4B');

    expect(EnrollmentForm::find($old))->not->toBeNull();
    expect(EnrollmentForm::find($old)->classes()->count())->toBe(2);
    expect(AuditLog::query()->where('action', 'enrollment_form.corrected')->exists())->toBeTrue();
});

it('formulir menolak kelas milik sekolah atau tahun ajaran lain', function () {
    actingAsRole(Role::Admin);
    $otherClass = SchoolClass::factory()->create();

    $this->postJson("/api/v1/schools/{$this->school->id}/enrollment-forms", [
        'academic_year' => '2026/2027', 'received_at' => '2026-07-01',
        'class_ids' => [$otherClass->id], 'reference' => 'Surat',
    ])->assertStatus(422)->assertJsonPath('errors.class_ids.0', 'Pilih kelas milik sekolah dan tahun ajaran yang sama.');
});

// --- Pendaftaran siswa (AC-ADM-02.4, 02.7, 02.10, 02.12) ---

/**
 * Kirim pendaftaran satu siswa ke kelas lewat API. Tanggal mulai ikut wajib (AC-AD-02.2).
 */
function enrollStudent(School $school, SchoolClass $class, array $data): TestResponse
{
    return test()->postJson("/api/v1/schools/{$school->id}/classes/{$class->id}/students", [
        'school_class_id' => $class->id, 'academic_year' => $class->academic_year, 'started_on' => '2026-07-13',
        ...$data,
    ]);
}

it('mendaftarkan siswa baru dengan nama, kelas, dan tanggal mulai ikut', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    enrollStudent($this->school, $class, ['name' => 'Rizky Pratama'])->assertCreated()->assertJsonPath('data.result', 'matched');

    expect(Student::query()->where('name', 'Rizky Pratama')->exists())->toBeTrue();
    expect(StudentEnrollment::query()->where('school_class_id', $class->id)->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'student_enrollment.created')->exists())->toBeTrue();
});

it('nama dan tanggal mulai ikut wajib, NIS dan NISN opsional', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    enrollStudent($this->school, $class, ['name' => null, 'started_on' => null])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'started_on']);
});

it('NIS dan NISN disimpan sebagai teks sehingga nol di depan tidak hilang', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    enrollStudent($this->school, $class, ['name' => 'Siti Nurhaliza', 'nis' => '0042', 'nisn' => '0012345678'])->assertCreated();

    $student = Student::query()->where('name', 'Siti Nurhaliza')->firstOrFail();
    expect($student->nis)->toBe('0042');
    expect($student->nisn)->toBe('0012345678');
});

it('pendaftaran berulang dengan NISN yang sama pada kelas yang sama tidak membuat data ganda', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);
    $payload = ['name' => 'Dewi Lestari', 'nisn' => '0012345678'];

    enrollStudent($this->school, $class, $payload)->assertCreated();
    enrollStudent($this->school, $class, $payload)->assertOk()->assertJsonPath('data.result', 'already_enrolled');

    expect(Student::query()->count())->toBe(1);
    expect(StudentEnrollment::query()->count())->toBe(1);
});

it('NISN yang sudah terdaftar ditolak dengan 409 beserta data siswa lama', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);
    Student::factory()->named('Rizky Pratama')->create(['nisn' => '0012345678', 'nis' => null]);

    enrollStudent($this->school, $class, ['name' => 'Siti Nurhaliza', 'nisn' => '0012345678'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'STUDENT_NISN_EXISTS')
        ->assertJsonPath('data.hold_reason', 'nisn_registered')
        ->assertJsonPath('data.allows_new_student', false)
        ->assertJsonPath('data.student.name', 'Rizky Pratama');

    // Membuat siswa baru dengan NISN itu tetap ditolak walau Admin memilihnya.
    enrollStudent($this->school, $class, ['name' => 'Siti Nurhaliza', 'nisn' => '0012345678', 'decision' => 'create_new', 'confirmation_source' => 'Konfirmasi sekolah'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('decision');

    expect(StudentEnrollment::query()->count())->toBe(0);
    expect(Student::query()->count())->toBe(1);
});

it('memakai data siswa lama dengan NISN terdaftar tidak membuat identitas baru', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);
    // Siswa yang sama tercatat di sekolah ini pada tahun ajaran sebelumnya.
    $existing = Student::factory()->named('Budi Santoso')->create(['nisn' => '0011111111', 'nis' => null]);
    StudentEnrollment::factory()->for($existing)->for($this->school)
        ->for(SchoolClass::factory()->for($this->school)->create(['name' => '3A', 'academic_year' => '2025/2026']), 'schoolClass')
        ->create(['academic_year' => '2025/2026', 'nis' => null]);

    enrollStudent($this->school, $class, [
        'name' => 'Budi Santoso', 'nisn' => '0011111111', 'decision' => 'use_existing', 'confirmation_source' => 'Konfirmasi sekolah',
    ])->assertCreated();

    expect(Student::query()->count())->toBe(1);
    expect(StudentEnrollment::query()->where('student_id', $existing->id)->count())->toBe(2);
});

it('NIS yang dipakai siswa lain di sekolah yang sama ditolak 422', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);
    enrollStudent($this->school, $class, ['name' => 'Dimas Saputra', 'nis' => '1021'])->assertCreated();

    enrollStudent($this->school, $class, ['name' => 'Bayu Pratama', 'nis' => '1021'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'STUDENT_NIS_TAKEN')
        ->assertJsonValidationErrors('nis');

    // Di sekolah lain NIS yang sama boleh.
    $otherSchool = School::factory()->create();
    $otherClass = SchoolClass::factory()->for($otherSchool)->create(['academic_year' => '2026/2027']);
    enrollStudent($otherSchool, $otherClass, ['name' => 'Bayu Pratama', 'nis' => '1021'])->assertCreated();
});

it('nama dan kelas sama: kemungkinan ganda, keputusan wajib menyertakan sumber konfirmasi', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);
    enrollStudent($this->school, $class, ['name' => 'Budi Santoso'])->assertCreated();

    enrollStudent($this->school, $class, ['name' => 'Budi Santoso'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'STUDENT_POSSIBLE_DUPLICATE')
        ->assertJsonPath('data.allows_new_student', true);

    enrollStudent($this->school, $class, ['name' => 'Budi Santoso', 'decision' => 'create_new'])
        ->assertStatus(422)
        ->assertJsonPath('errors.confirmation_source.0', 'Isi sumber konfirmasi sekolah.');

    // Pakai data lama: siswa itu sudah di kelas ini, jadi tidak ada data baru.
    enrollStudent($this->school, $class, ['name' => 'Budi Santoso', 'decision' => 'use_existing', 'confirmation_source' => 'Konfirmasi PIC'])
        ->assertOk()
        ->assertJsonPath('data.result', 'already_enrolled');
    expect(Student::query()->count())->toBe(1);

    // Simpan sebagai siswa baru: dua siswa berbeda dengan nama sama.
    enrollStudent($this->school, $class, ['name' => 'Budi Santoso', 'decision' => 'create_new', 'confirmation_source' => 'Kembar nama, dikonfirmasi wali kelas'])
        ->assertCreated();
    expect(Student::query()->count())->toBe(2);
    expect(AuditLog::query()->where('action', 'student_enrollment.created')->latest('id')->firstOrFail()->reason)
        ->toBe('Kembar nama, dikonfirmasi wali kelas');
});

it('memakai siswa yang ada tetap ditahan bila siswa itu sudah di kelas lain tahun ajaran ini', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);
    $existing = Student::factory()->named('Budi Santoso')->create(['nisn' => '0011111111', 'nis' => null]);
    StudentEnrollment::factory()->for($existing)->for($this->school)
        ->for(SchoolClass::factory()->for($this->school)->create(['name' => '5A', 'academic_year' => '2026/2027']), 'schoolClass')
        ->create(['academic_year' => '2026/2027', 'nis' => null]);

    // Tidak dipindahkan otomatis dan tidak membuat keikutsertaan kedua (AC-ADM-02.10, 02.11).
    enrollStudent($this->school, $class, [
        'name' => 'Budi Santoso', 'nisn' => '0011111111', 'decision' => 'use_existing', 'confirmation_source' => 'Konfirmasi sekolah',
    ])->assertStatus(409)->assertJsonPath('data.hold_reason', 'class_mismatch');

    expect(StudentEnrollment::query()->where('student_id', $existing->id)->count())->toBe(1);
});

it('keikutsertaan baru berstatus tervalidasi dan memakai tanggal mulai yang diberikan', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    enrollStudent($this->school, $class, ['name' => 'Nadia Putri', 'started_on' => '2027-01-05'])->assertCreated();

    $enrollment = StudentEnrollment::query()->firstOrFail();
    expect($enrollment->status)->toBe(EnrollmentStatus::Validated);
    expect($enrollment->started_on->toDateString())->toBe('2027-01-05');
    expect($enrollment->status->canJoinGroup())->toBeTrue();
});

it('menolak kelas yang bukan milik tahun ajaran yang dikirim', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    enrollStudent($this->school, $class, ['name' => 'Rizky Pratama', 'academic_year' => '2027/2028'])
        ->assertStatus(422)
        ->assertJsonPath('errors.school_class_id.0', 'Pilih kelas milik sekolah dan tahun ajaran yang sama.');
});

// --- Jendela aktif siswa (AC-AD-02.7, AC-ADM-02.15) ---

it('siswa hanya muncul pada tanggal saat ia aktif mengikuti pembelajaran', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    // Ikut sejak awal tahun ajaran.
    StudentEnrollment::factory()->for($this->school)->for($class, 'schoolClass')
        ->for(Student::factory()->named('Siswa Semester 1'))->create(['started_on' => '2026-07-13', 'academic_year' => '2026/2027']);

    // Baru bergabung di semester 2.
    StudentEnrollment::factory()->for($this->school)->for($class, 'schoolClass')
        ->for(Student::factory()->named('Siswa Semester 2'))->create(['started_on' => '2027-01-05', 'academic_year' => '2026/2027']);

    $sem1 = $this->getJson("/api/v1/schools/{$this->school->id}/classes/{$class->id}/students?on=2026-09-01")
        ->assertOk()->json('data');
    $sem2 = $this->getJson("/api/v1/schools/{$this->school->id}/classes/{$class->id}/students?on=2027-02-01")
        ->assertOk()->json('data');

    expect(collect($sem1)->pluck('name')->all())->toBe(['Siswa Semester 1']);
    expect(collect($sem2)->pluck('name')->all())->toBe(['Siswa Semester 1', 'Siswa Semester 2']);
});

it('siswa yang sudah keluar tidak muncul setelah tanggal berhentinya', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    StudentEnrollment::factory()->for($this->school)->for($class, 'schoolClass')
        ->for(Student::factory()->named('Siswa Keluar'))->withdrawn('2026-12-20')
        ->create(['started_on' => '2026-07-13', 'academic_year' => '2026/2027']);

    expect(StudentEnrollments::activeOn($class, CarbonImmutable::parse('2026-09-01')))->toHaveCount(1);
    expect(StudentEnrollments::activeOn($class, CarbonImmutable::parse('2027-02-01')))->toHaveCount(0);
});

// --- Hak akses ---

it('owner dapat melihat kelas dan siswa tetapi tidak mengubahnya', function () {
    actingAsRole(Role::Owner);
    $class = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    $this->getJson("/api/v1/schools/{$this->school->id}/classes")->assertOk();
    $this->getJson("/api/v1/schools/{$this->school->id}/classes/{$class->id}/students")->assertOk();
    $this->getJson("/api/v1/schools/{$this->school->id}/enrollment-forms")->assertOk();

    $this->postJson("/api/v1/schools/{$this->school->id}/classes", ['academic_year' => '2026/2027', 'name' => '6A', 'grade' => 6])
        ->assertForbidden();
    $this->postJson("/api/v1/schools/{$this->school->id}/classes/{$class->id}/students", [
        'name' => 'Rizky', 'school_class_id' => $class->id, 'academic_year' => '2026/2027',
    ])->assertForbidden();
});

it('peran selain owner dan admin tidak dapat melihat peserta', function (Role $role) {
    actingAsRole($role);

    $this->getJson("/api/v1/schools/{$this->school->id}/classes")->assertForbidden();
})->with('all_roles_except_owner_admin');

it('tamu menerima 401', function () {
    $this->getJson("/api/v1/schools/{$this->school->id}/classes")->assertUnauthorized();
    $this->postJson("/api/v1/schools/{$this->school->id}/classes", [])->assertUnauthorized();
});
