<?php

namespace App\Domain\Enrollment;

use App\Domain\Matching\NameNormalizer;
use App\Enums\StudentHoldReason;
use App\Enums\StudentMatchResult;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;

/**
 * Pencocokan satu baris data siswa dengan identitas yang sudah tersimpan (SRS revisi 2026-12-07).
 *
 * Aturan diperiksa berurutan dan berhenti pada aturan pertama yang terpenuhi:
 *   1. NISN sudah terdaftar (sekolah mana pun)    -> siswa baru ditolak; Admin memakai data siswa lama (AC-AD-02.3)
 *   2. NIS dipakai siswa lain di sekolah ini       -> Ditolak tanpa pilihan (AC-AD-02.3)
 *   3. Nama dan kelas sama dengan siswa yang ada   -> Kemungkinan Ganda; Admin memilih (AC-AD-02.4)
 *   4. Selain itu                                  -> Siswa Baru
 *
 * Siswa yang sudah terdaftar tahun ajaran ini di kelas yang sama berstatus Sudah Terdaftar, di kelas lain
 * ditahan dan tidak dipindahkan otomatis. NIS atau NISN yang kosong (atau "-") tidak dibandingkan.
 */
class StudentMatcher
{
    /**
     * @param  array{name: string, nis?: string|null, nisn?: string|null}  $row
     */
    public static function match(array $row, School $school, string $academicYear, SchoolClass $class): StudentMatch
    {
        $name = NameNormalizer::normalize($row['name']);
        $nis = NameNormalizer::blankToNull($row['nis'] ?? null);
        $nisn = NameNormalizer::blankToNull($row['nisn'] ?? null);

        // 1. NISN bersifat nasional, jadi dicari tanpa dibatasi sekolah.
        if ($nisn !== null && ($byNisn = Student::query()->where('nisn', $nisn)->first()) !== null) {
            $enrolled = self::resolveEnrollment($byNisn, $school, $academicYear, $class);

            return $enrolled->result === StudentMatchResult::Matched
                ? StudentMatch::held(StudentHoldReason::NisnRegistered, $byNisn)
                : $enrolled;
        }

        // 2. NIS hanya unik dalam satu sekolah, jadi dicari lewat keikutsertaan di sekolah ini.
        if ($nis !== null) {
            $byNis = Student::query()
                ->whereHas('enrollments', fn ($q) => $q->where('school_id', $school->id)->where('nis', $nis))
                ->first(['id', 'name', 'nis', 'nisn']);

            if ($byNis !== null) {
                return StudentMatch::rejected(StudentHoldReason::NisTaken, $byNis);
            }
        }

        // 3. Nama yang sama (setelah disamakan penulisannya) di kelas yang sama.
        $sameName = Student::query()
            ->where('normalized_name', $name)
            ->whereHas('enrollments', fn ($q) => $q->where('school_class_id', $class->id))
            ->first(['id', 'name', 'nis', 'nisn']);

        if ($sameName !== null) {
            return StudentMatch::held(StudentHoldReason::PossibleDuplicate, $sameName, self::enrollmentOf($sameName, $class));
        }

        return StudentMatch::new();
    }

    /**
     * Siswa yang dipakai sudah punya keikutsertaan di tahun ajaran ini: kelas sama berarti
     * Sudah Terdaftar (bukan kesalahan), kelas lain ditahan dan tidak dipindahkan otomatis.
     */
    public static function resolveEnrollment(Student $student, School $school, string $academicYear, SchoolClass $class): StudentMatch
    {
        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->with('schoolClass:id,name')
            ->first();

        if ($enrollment === null) {
            return StudentMatch::matched($student);
        }

        return $enrollment->school_class_id === $class->id
            ? StudentMatch::alreadyEnrolled($student, $enrollment)
            : StudentMatch::held(StudentHoldReason::ClassMismatch, $student, $enrollment);
    }

    private static function enrollmentOf(Student $student, SchoolClass $class): ?StudentEnrollment
    {
        return StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('school_class_id', $class->id)
            ->with('schoolClass:id,name')
            ->first();
    }
}
