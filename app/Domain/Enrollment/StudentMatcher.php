<?php

namespace App\Domain\Enrollment;

use App\Domain\Matching\NameNormalizer;
use App\Enums\StudentHoldReason;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;

/**
 * Pencocokan satu baris data siswa dengan identitas yang sudah tersimpan (AC-ADM-02.6).
 *
 * Aturan diperiksa berurutan dan berhenti pada aturan pertama yang terpenuhi:
 *   a. NISN sama + nama sama                                   -> Cocok
 *   b. NISN sama + nama berbeda                                 -> Ditahan (Identitas Bertentangan)
 *   c. NIS sama di sekolah ini + NISN sama/tak dibanding + nama sama -> Cocok
 *   d. NIS sama di sekolah ini + nama atau NISN berbeda         -> Ditahan (Identitas Bertentangan)
 *   e. Tanpa NIS/NISN, sekolah sama, nama beda tipis            -> Ditahan (Kemungkinan Duplikasi)
 *   f. Selain itu                                               -> Siswa Baru
 *
 * NIS atau NISN yang kosong di salah satu sisi tidak dibandingkan.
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

        // a & b: NISN bersifat nasional, jadi dicari tanpa dibatasi sekolah.
        if ($nisn !== null && ($byNisn = Student::query()->where('nisn', $nisn)->first()) !== null) {
            return $byNisn->normalized_name === $name
                ? self::resolveEnrollment($byNisn, $school, $academicYear, $class)
                : StudentMatch::held(StudentHoldReason::ConflictingIdentity, $byNisn);
        }

        // c & d: NIS hanya unik dalam satu sekolah, jadi dicari lewat keikutsertaan di sekolah ini.
        if ($nis !== null) {
            $byNis = Student::query()
                ->whereHas('enrollments', fn ($q) => $q->where('school_id', $school->id)->where('nis', $nis))
                ->first();

            if ($byNis !== null) {
                $nameMatches = $byNis->normalized_name === $name;
                // NISN hanya dibandingkan bila keduanya terisi.
                $nisnConflicts = $nisn !== null && $byNis->nisn !== null && $byNis->nisn !== $nisn;

                return $nameMatches && ! $nisnConflicts
                    ? self::resolveEnrollment($byNis, $school, $academicYear, $class)
                    : StudentMatch::held(StudentHoldReason::ConflictingIdentity, $byNis);
            }
        }

        // e: tanpa identitas angka yang bisa dibandingkan, nama yang beda tipis ditahan agar
        // Admin memutuskan; hanya di sekolah yang sama.
        if ($nis === null && $nisn === null) {
            $similar = self::findSimilarInSchool($name, $school);

            if ($similar !== null) {
                return StudentMatch::held(StudentHoldReason::PossibleDuplicate, $similar);
            }
        }

        return StudentMatch::new();
    }

    /**
     * Siswa yang cocok sudah punya keikutsertaan di tahun ajaran ini: kelas sama berarti
     * Sudah Terdaftar (bukan kesalahan, AC-ADM-02.10), kelas lain ditahan dan tidak dipindahkan
     * otomatis (AC-ADM-02.11).
     */
    public static function resolveEnrollment(Student $student, School $school, string $academicYear, SchoolClass $class): StudentMatch
    {
        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->first();

        if ($enrollment === null) {
            return StudentMatch::matched($student);
        }

        return $enrollment->school_class_id === $class->id
            ? StudentMatch::alreadyEnrolled($student, $enrollment)
            : StudentMatch::held(StudentHoldReason::ClassMismatch, $student, $enrollment);
    }

    /**
     * Nama yang beda paling banyak 1 huruf (nama <= 10 huruf) atau 2 huruf (lebih panjang).
     * Dibatasi siswa yang punya keikutsertaan di sekolah ini.
     */
    private static function findSimilarInSchool(string $name, School $school): ?Student
    {
        $candidates = Student::query()
            ->whereHas('enrollments', fn ($q) => $q->where('school_id', $school->id))
            // Saringan awal di DB: nama dengan awalan sama, agar tabel tidak dimuat seluruhnya.
            ->where('normalized_name', 'like', mb_substr($name, 0, 3).'%')
            ->limit(50)
            ->get(['id', 'name', 'normalized_name', 'nis', 'nisn']);

        return $candidates->first(fn (Student $s) => NameNormalizer::differsSlightly($s->normalized_name, $name));
    }
}
