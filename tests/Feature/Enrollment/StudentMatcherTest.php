<?php

use App\Domain\Enrollment\StudentMatch;
use App\Domain\Enrollment\StudentMatcher;
use App\Enums\StudentHoldReason;
use App\Enums\StudentMatchResult;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;

/**
 * Enam aturan pencocokan identitas siswa (AC-ADM-02.6), diperiksa berurutan dan berhenti
 * pada aturan pertama yang terpenuhi.
 */
beforeEach(function () {
    $this->school = School::factory()->create();
    $this->class = SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'grade' => 4]);
    $this->other = SchoolClass::factory()->for($this->school)->create(['name' => '4B', 'grade' => 4]);
});

function matchRow(array $row, ?SchoolClass $class = null): StudentMatch
{
    return StudentMatcher::match($row, test()->school, '2026/2027', $class ?? test()->class);
}

/**
 * Siswa tersimpan + keikutsertaannya di sekolah ini, agar aturan c/d/e punya data pembanding.
 */
function existingStudent(array $attrs, ?SchoolClass $class = null, ?string $nis = null): Student
{
    $student = Student::factory()->named($attrs['name'])->create([
        'nis' => $attrs['nis'] ?? null,
        'nisn' => $attrs['nisn'] ?? null,
    ]);

    StudentEnrollment::factory()
        ->for($student)
        ->for(test()->school)
        ->for($class ?? test()->class, 'schoolClass')
        ->create(['academic_year' => '2026/2027', 'nis' => $nis ?? $attrs['nis'] ?? null]);

    return $student;
}

it('aturan a: NISN sama dan nama sama menghasilkan Cocok', function () {
    $student = Student::factory()->named('Rizky Pratama')->create(['nisn' => '0012345678', 'nis' => null]);

    $match = matchRow(['name' => 'Rizky Pratama', 'nisn' => '0012345678']);

    expect($match->result)->toBe(StudentMatchResult::Matched);
    expect($match->student->id)->toBe($student->id);
});

it('aturan a: nama dengan penulisan berbeda tetap Cocok', function () {
    Student::factory()->named('Rizky Pratama')->create(['nisn' => '0012345678', 'nis' => null]);

    expect(matchRow(['name' => '  RIZKY   Pratama ', 'nisn' => '0012345678'])->result)
        ->toBe(StudentMatchResult::Matched);
});

it('aturan b: NISN sama tetapi nama berbeda menghasilkan Ditahan Identitas Bertentangan', function () {
    Student::factory()->named('Rizky Pratama')->create(['nisn' => '0012345678', 'nis' => null]);

    $match = matchRow(['name' => 'Siti Nurhaliza', 'nisn' => '0012345678']);

    expect($match->result)->toBe(StudentMatchResult::Held);
    expect($match->holdReason)->toBe(StudentHoldReason::ConflictingIdentity);
});

it('aturan c: NIS sama di sekolah ini dan nama sama menghasilkan Cocok', function () {
    $student = existingStudent(['name' => 'Dimas Saputra', 'nis' => '1021'], test()->other, '1021');

    // Kelas berbeda, jadi hasilnya Ditahan Kelas Tidak Sesuai — identitasnya tetap dikenali.
    $match = matchRow(['name' => 'Dimas Saputra', 'nis' => '1021']);

    expect($match->student->id)->toBe($student->id);
    expect($match->holdReason)->toBe(StudentHoldReason::ClassMismatch);
});

it('aturan c: NIS sama, NISN kosong di salah satu sisi tidak dibandingkan', function () {
    $student = existingStudent(['name' => 'Dewi Lestari', 'nis' => '1030', 'nisn' => null], test()->class, '1030');

    $match = matchRow(['name' => 'Dewi Lestari', 'nis' => '1030', 'nisn' => '0098765432']);

    // Sudah terdaftar di kelas yang sama: bukan kesalahan (AC-ADM-02.10).
    expect($match->result)->toBe(StudentMatchResult::AlreadyEnrolled);
    expect($match->student->id)->toBe($student->id);
});

it('aturan d: NIS sama tetapi nama berbeda menghasilkan Ditahan', function () {
    existingStudent(['name' => 'Dimas Saputra', 'nis' => '1021'], test()->class, '1021');

    $match = matchRow(['name' => 'Bayu Pratama', 'nis' => '1021']);

    expect($match->result)->toBe(StudentMatchResult::Held);
    expect($match->holdReason)->toBe(StudentHoldReason::ConflictingIdentity);
});

it('aturan d: NIS sama tetapi NISN berbeda menghasilkan Ditahan', function () {
    existingStudent(['name' => 'Dimas Saputra', 'nis' => '1021', 'nisn' => '0011111111'], test()->class, '1021');

    $match = matchRow(['name' => 'Dimas Saputra', 'nis' => '1021', 'nisn' => '0022222222']);

    expect($match->result)->toBe(StudentMatchResult::Held);
    expect($match->holdReason)->toBe(StudentHoldReason::ConflictingIdentity);
});

it('NIS sama di sekolah lain tidak dianggap cocok', function () {
    $otherSchool = School::factory()->create();
    $otherClass = SchoolClass::factory()->for($otherSchool)->create();
    $student = Student::factory()->named('Dimas Saputra')->create(['nis' => '1021', 'nisn' => null]);
    StudentEnrollment::factory()->for($student)->for($otherSchool)->for($otherClass, 'schoolClass')
        ->create(['academic_year' => '2026/2027', 'nis' => '1021']);

    expect(matchRow(['name' => 'Dimas Saputra', 'nis' => '1021'])->result)->toBe(StudentMatchResult::New);
});

it('aturan e: tanpa NIS dan NISN, nama beda tipis menghasilkan Ditahan Kemungkinan Duplikasi', function () {
    existingStudent(['name' => 'Budi Santoso', 'nis' => null, 'nisn' => null]);

    $match = matchRow(['name' => 'Budi Santosa']);

    expect($match->result)->toBe(StudentMatchResult::Held);
    expect($match->holdReason)->toBe(StudentHoldReason::PossibleDuplicate);
});

it('aturan e tidak berlaku bila NIS atau NISN diisi', function () {
    existingStudent(['name' => 'Budi Santoso', 'nis' => null, 'nisn' => null]);

    expect(matchRow(['name' => 'Budi Santosa', 'nisn' => '0055555555'])->result)->toBe(StudentMatchResult::New);
});

it('aturan f: data yang tidak cocok sama sekali menghasilkan Siswa Baru', function () {
    existingStudent(['name' => 'Budi Santoso', 'nis' => '1001', 'nisn' => '0011111111'], test()->class, '1001');

    expect(matchRow(['name' => 'Siti Aminah', 'nis' => '2002', 'nisn' => '0099999999'])->result)
        ->toBe(StudentMatchResult::New);
});

it('nama kosong atau tanda hubung pada NIS/NISN dianggap tidak diisi', function () {
    existingStudent(['name' => 'Budi Santoso', 'nis' => null, 'nisn' => null]);

    // NIS "-" diperlakukan kosong, sehingga aturan e tetap berlaku.
    expect(matchRow(['name' => 'Budi Santosa', 'nis' => '-', 'nisn' => ' '])->result)
        ->toBe(StudentMatchResult::Held);
});

it('siswa yang sudah terdaftar di kelas lain ditahan dan tidak dipindahkan otomatis', function () {
    $student = existingStudent(['name' => 'Nadia Putri', 'nisn' => '0033333333'], test()->other);

    $match = matchRow(['name' => 'Nadia Putri', 'nisn' => '0033333333']);

    expect($match->result)->toBe(StudentMatchResult::Held);
    expect($match->holdReason)->toBe(StudentHoldReason::ClassMismatch);
    expect($student->enrollments()->first()->school_class_id)->toBe(test()->other->id);
});

it('pesan baris ditahan menyebut alasan dan siswa terkait', function () {
    existingStudent(['name' => 'Rizky Pratama', 'nisn' => '0012345678']);

    $message = matchRow(['name' => 'Siti Nurhaliza', 'nisn' => '0012345678'])->message();

    expect($message)->toContain('Identitas Bertentangan')->toContain('Rizky Pratama')->toContain('0012345678');
});
