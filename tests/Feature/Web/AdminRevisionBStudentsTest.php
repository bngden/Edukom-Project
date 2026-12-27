<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;

beforeEach(function () {
    $this->withoutVite();
    $this->school = School::factory()->create();
    $this->class = SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'academic_year' => '2026/2027']);
});

it('form Tambah siswa memakai templat URL kiriman yang benar, bukan query string', function () {
    actingAsRole(Role::Admin);

    $this->get("/admin/peserta-kelas?sekolah={$this->school->id}&tahun=2026/2027&tab=siswa")
        ->assertOk()
        ->assertSee("/admin/peserta-kelas/{$this->school->id}/siswa/__CLASS__", false)
        ->assertDontSee('?sekolah='.$this->school->id.'/siswa/', false);
});

it('admin menyimpan siswa ke kelas yang dipilih lewat URL kiriman form', function () {
    actingAsRole(Role::Admin);

    $this->post("/admin/peserta-kelas/{$this->school->id}/siswa/{$this->class->id}", [
        'academic_year' => '2026/2027', 'name' => 'Budi Santoso', 'school_class_id' => $this->class->id, 'started_on' => '2026-07-20',
    ])->assertRedirect();

    expect(Student::query()->where('name', 'Budi Santoso')->exists())->toBeTrue();
});

it('admin mengubah nama, NIS, dan NISN siswa dan tercatat di audit', function () {
    actingAsRole(Role::Admin);
    $student = Student::factory()->create(['name' => 'Budi', 'nis' => '001', 'nisn' => '111']);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id, 'school_id' => $this->school->id, 'school_class_id' => $this->class->id,
        'academic_year' => '2026/2027', 'nis' => '001',
    ]);

    $this->patch("/admin/peserta-kelas/keikutsertaan/{$enrollment->id}/siswa", ['name' => 'Budi Baru', 'nis' => '002', 'nisn' => '222'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    expect($student->fresh()->only(['name', 'nis', 'nisn']))->toBe(['name' => 'Budi Baru', 'nis' => '002', 'nisn' => '222'])
        ->and($enrollment->fresh()->nis)->toBe('002')
        ->and(AuditLog::query()->where('action', 'student.updated')->exists())->toBeTrue();

    // Menyimpan nilai miliknya sendiri tidak dianggap bentrok.
    $this->patch("/admin/peserta-kelas/keikutsertaan/{$enrollment->id}/siswa", ['name' => 'Budi Baru', 'nis' => '002', 'nisn' => '222'])
        ->assertSessionHasNoErrors();
});

it('ubah siswa menolak NIS atau NISN yang dipakai siswa lain', function () {
    actingAsRole(Role::Admin);
    $other = Student::factory()->create(['nis' => '900', 'nisn' => '999']);
    StudentEnrollment::factory()->create([
        'student_id' => $other->id, 'school_id' => $this->school->id, 'school_class_id' => $this->class->id,
        'academic_year' => '2026/2027', 'nis' => '900',
    ]);
    $student = Student::factory()->create(['nis' => '001', 'nisn' => '111']);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id, 'school_id' => $this->school->id, 'school_class_id' => $this->class->id,
        'academic_year' => '2026/2027', 'nis' => '001',
    ]);

    $this->patch("/admin/peserta-kelas/keikutsertaan/{$enrollment->id}/siswa", ['name' => 'Budi', 'nis' => '900', 'nisn' => '999'])
        ->assertSessionHasErrors(['nis', 'nisn'], errorBag: 'editStudent');
});

it('hanya admin yang dapat mengubah siswa', function () {
    actingAsRole(Role::Tentor);
    $enrollment = StudentEnrollment::factory()->create(['school_id' => $this->school->id, 'school_class_id' => $this->class->id, 'academic_year' => '2026/2027']);

    $this->patch("/admin/peserta-kelas/keikutsertaan/{$enrollment->id}/siswa", ['name' => 'X Y'])->assertForbidden();
});

it('halaman galat memakai tampilan Indonesia tanpa detail kode', function () {
    config(['app.debug' => false]);
    actingAsRole(Role::Admin);

    $this->get('/admin/peserta-kelas/halaman-tidak-ada')
        ->assertNotFound()
        ->assertSee('Halaman tidak ditemukan')
        ->assertDontSee('Stack trace');

    expect(config('app.debug'))->toBeFalse();
});

it('NIS dan NISN tidak tampil di halaman siswa, tetapi ubah nama lewat form tidak menghapusnya', function () {
    actingAsRole(Role::Admin);
    $student = Student::factory()->create(['name' => 'Budi', 'nis' => '7654321', 'nisn' => '9988776655']);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id, 'school_id' => $this->school->id, 'school_class_id' => $this->class->id,
        'academic_year' => '2026/2027', 'nis' => '7654321',
    ]);

    $html = $this->get("/admin/peserta-kelas?sekolah={$this->school->id}&tahun=2026/2027&tab=siswa")
        ->assertOk()->assertDontSee('NISN')->assertDontSee('NIS ')->getContent();

    // Ambil isi form Ubah siswa apa adanya, lalu ganti nama saja.
    preg_match('/<dialog id="ubah-siswa-'.$enrollment->id.'".*?<\/dialog>/s', $html, $dialog);
    preg_match_all('/<input type="hidden" name="(\w+)" value="([^"]*)"/', $dialog[0], $fields, PREG_SET_ORDER);
    $payload = collect($fields)->mapWithKeys(fn ($m) => [$m[1] => html_entity_decode($m[2])])->except(['_token', '_method'])->all();
    $payload['name'] = 'Budi Baru';

    $this->patch("/admin/peserta-kelas/keikutsertaan/{$enrollment->id}/siswa", $payload)->assertSessionHasNoErrors();

    expect($student->fresh()->only(['name', 'nis', 'nisn']))->toBe(['name' => 'Budi Baru', 'nis' => '7654321', 'nisn' => '9988776655'])
        ->and($enrollment->fresh()->nis)->toBe('7654321');
});
