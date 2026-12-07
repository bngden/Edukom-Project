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
 * Aturan pencocokan identitas siswa revisi 2026-12-07 (AC-AD-02.3, AC-AD-02.4), diperiksa berurutan:
 * NISN terdaftar → NIS dipakai siswa lain di sekolah ini → nama + kelas sama → siswa baru.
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
 * Siswa tersimpan + keikutsertaannya di sekolah ini tahun ajaran 2026/2027.
 */
function existingStudent(array $attrs, ?SchoolClass $class = null): Student
{
    $student = Student::factory()->named($attrs['name'])->create([
        'nis' => $attrs['nis'] ?? null,
        'nisn' => $attrs['nisn'] ?? null,
    ]);

    StudentEnrollment::factory()
        ->for($student)
        ->for(test()->school)
        ->for($class ?? test()->class, 'schoolClass')
        ->create(['academic_year' => '2026/2027', 'nis' => $attrs['nis'] ?? null]);

    return $student;
}

it('NISN yang sudah terdaftar ditolak sebagai siswa baru dan menawarkan siswa lama', function () {
    $student = Student::factory()->named('Rizky Pratama')->create(['nisn' => '0012345678', 'nis' => null]);

    // Nama sama maupun berbeda: siswa baru tetap ditolak, Admin memilih memakai data lama.
    foreach (['Rizky Pratama', 'Siti Nurhaliza'] as $name) {
        $match = matchRow(['name' => $name, 'nisn' => '0012345678']);

        expect($match->result)->toBe(StudentMatchResult::Held);
        expect($match->holdReason)->toBe(StudentHoldReason::NisnRegistered);
        expect($match->student->id)->toBe($student->id);
        expect($match->allowsNewStudent())->toBeFalse();
    }
});

it('NISN dicari lintas sekolah', function () {
    $otherSchool = School::factory()->create();
    $student = Student::factory()->named('Rizky Pratama')->create(['nisn' => '0012345678']);
    StudentEnrollment::factory()->for($student)->for($otherSchool)
        ->for(SchoolClass::factory()->for($otherSchool)->create(), 'schoolClass')
        ->create(['academic_year' => '2025/2026']);

    expect(matchRow(['name' => 'Rizky Pratama', 'nisn' => '0012345678'])->holdReason)->toBe(StudentHoldReason::NisnRegistered);
});

it('siswa dengan NISN yang sudah terdaftar di kelas ini tahun ajaran ini berstatus Sudah Terdaftar', function () {
    $student = existingStudent(['name' => 'Dewi Lestari', 'nisn' => '0098765432']);

    $match = matchRow(['name' => 'Dewi Lestari', 'nisn' => '0098765432']);

    expect($match->result)->toBe(StudentMatchResult::AlreadyEnrolled);
    expect($match->student->id)->toBe($student->id);
});

it('siswa dengan NISN yang sudah di kelas lain tahun ajaran ini ditahan dan tidak dipindahkan otomatis', function () {
    $student = existingStudent(['name' => 'Nadia Putri', 'nisn' => '0033333333'], test()->other);

    $match = matchRow(['name' => 'Nadia Putri', 'nisn' => '0033333333']);

    expect($match->result)->toBe(StudentMatchResult::Held);
    expect($match->holdReason)->toBe(StudentHoldReason::ClassMismatch);
    expect($student->enrollments()->first()->school_class_id)->toBe(test()->other->id);
});

it('NIS yang dipakai siswa lain di sekolah yang sama ditolak tanpa pilihan', function () {
    $student = existingStudent(['name' => 'Dimas Saputra', 'nis' => '1021'], test()->other);

    $match = matchRow(['name' => 'Bayu Pratama', 'nis' => '1021']);

    expect($match->result)->toBe(StudentMatchResult::Rejected);
    expect($match->holdReason)->toBe(StudentHoldReason::NisTaken);
    expect($match->student->id)->toBe($student->id);
    expect($match->isHeld())->toBeFalse();
    expect($match->needsAttention())->toBeTrue();
});

it('NIS yang sama di sekolah lain boleh', function () {
    $otherSchool = School::factory()->create();
    $student = Student::factory()->named('Dimas Saputra')->create(['nis' => '1021', 'nisn' => null]);
    StudentEnrollment::factory()->for($student)->for($otherSchool)
        ->for(SchoolClass::factory()->for($otherSchool)->create(), 'schoolClass')
        ->create(['academic_year' => '2026/2027', 'nis' => '1021']);

    expect(matchRow(['name' => 'Bayu Pratama', 'nis' => '1021'])->result)->toBe(StudentMatchResult::New);
});

it('nama dan kelas yang sama ditandai Kemungkinan Ganda', function () {
    $student = existingStudent(['name' => 'Budi Santoso']);

    $match = matchRow(['name' => '  BUDI   santoso ']);

    expect($match->result)->toBe(StudentMatchResult::Held);
    expect($match->holdReason)->toBe(StudentHoldReason::PossibleDuplicate);
    expect($match->student->id)->toBe($student->id);
    expect($match->allowsNewStudent())->toBeTrue();
});

it('nama sama di kelas lain atau nama beda tipis bukan kemungkinan ganda', function () {
    existingStudent(['name' => 'Budi Santoso'], test()->other);
    existingStudent(['name' => 'Siti Aminah']);

    expect(matchRow(['name' => 'Budi Santoso'])->result)->toBe(StudentMatchResult::New);
    expect(matchRow(['name' => 'Siti Aminan'])->result)->toBe(StudentMatchResult::New);
});

it('data yang tidak cocok sama sekali menghasilkan Siswa Baru', function () {
    existingStudent(['name' => 'Budi Santoso', 'nis' => '1001', 'nisn' => '0011111111']);

    expect(matchRow(['name' => 'Siti Aminah', 'nis' => '2002', 'nisn' => '0099999999'])->result)
        ->toBe(StudentMatchResult::New);
});

it('tanda hubung atau spasi pada NIS/NISN dianggap tidak diisi', function () {
    existingStudent(['name' => 'Budi Santoso', 'nis' => '1001']);

    expect(matchRow(['name' => 'Siti Aminah', 'nis' => '-', 'nisn' => ' '])->result)->toBe(StudentMatchResult::New);
});

it('pesan menyebut alasan dan siswa terkait', function () {
    existingStudent(['name' => 'Rizky Pratama', 'nisn' => '0012345678'], test()->other);
    Student::factory()->named('Dewi Lestari')->create(['nisn' => '0055555555']);

    $message = matchRow(['name' => 'Siti Nurhaliza', 'nisn' => '0055555555'])->message();

    expect($message)->toContain('NISN Sudah Terdaftar')->toContain('Dewi Lestari')->toContain('0055555555');
});
