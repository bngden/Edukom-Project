<?php

namespace App\Domain\Enrollment;

use App\Domain\Audit\Audit;
use App\Domain\Matching\NameNormalizer;
use App\Enums\EnrollmentStatus;
use App\Enums\StudentMatchResult;
use App\Exceptions\ApiException;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pendaftaran siswa pada satu kelas (AD-02). Satu baris sekaligus; unggah berkas (StudentImport)
 * memakai aksi yang sama per baris.
 */
class StudentEnrollments
{
    /**
     * Daftarkan satu siswa. Bila barisnya ditolak atau ditahan (AC-AD-02.3, 02.4), tidak ada data yang dibuat
     * dan pemanggil menerima hasil pencocokannya untuk ditampilkan ke Admin.
     *
     * @param  array{name: string, nis?: string|null, nisn?: string|null, started_on: string, confirmation_source?: string|null}  $row
     * @param  'use_existing'|'create_new'|null  $decision  keputusan Admin atas baris yang ditahan
     */
    public static function enroll(
        School $school,
        string $academicYear,
        SchoolClass $class,
        array $row,
        ?string $decision = null,
    ): StudentMatch {
        return DB::transaction(function () use ($school, $academicYear, $class, $row, $decision) {
            self::assertClassBelongs($school, $academicYear, $class);

            $match = StudentMatcher::match($row, $school, $academicYear, $class);

            // NIS yang dipakai siswa lain di sekolah ini ditolak tanpa pilihan (AC-AD-02.3).
            if ($match->result === StudentMatchResult::Rejected) {
                return $match;
            }

            // Baris ditahan hanya diproses bila Admin sudah memutuskan dan mengisi sumber konfirmasi.
            if ($match->isHeld()) {
                if ($decision === null) {
                    return $match;
                }

                if (blank($row['confirmation_source'] ?? null)) {
                    throw ApiException::validation('Keputusan atas baris yang ditahan wajib menyertakan sumber konfirmasi sekolah.', [
                        'confirmation_source' => ['Isi sumber konfirmasi sekolah.'],
                    ]);
                }

                if ($decision === 'use_existing' && $match->student === null) {
                    throw ApiException::validation('Tidak ada siswa yang dapat dipakai untuk baris ini.', [
                        'decision' => ['Pilih simpan sebagai siswa baru.'],
                    ]);
                }

                // NISN yang sudah terdaftar tidak boleh dipakai siswa baru (AC-AD-02.3).
                if ($decision === 'create_new' && ! $match->allowsNewStudent()) {
                    throw ApiException::validation('Siswa baru tidak dapat dibuat untuk baris ini.', [
                        'decision' => [$match->holdReason->label().'. Pakai data siswa yang ada atau periksa ulang datanya.'],
                    ]);
                }
            }

            // Admin memilih memakai siswa yang ada: keikutsertaannya diperiksa lagi, karena siswa itu
            // bisa sudah terdaftar tahun ajaran ini (kelas sama → Sudah Terdaftar, kelas lain → ditahan).
            if ($match->isHeld() && $decision === 'use_existing') {
                $match = StudentMatcher::resolveEnrollment($match->student, $school, $academicYear, $class);

                if ($match->isHeld()) {
                    return $match;
                }
            }

            // Sudah terdaftar di kelas yang sama: tidak membuat data ganda (AC-ADM-02.10).
            if ($match->result === StudentMatchResult::AlreadyEnrolled) {
                return $match;
            }

            $student = match (true) {
                $match->result === StudentMatchResult::Matched => $match->student,
                $decision === 'use_existing' => $match->student,
                default => self::createStudent($row),
            };

            $enrollment = self::createEnrollment($school, $academicYear, $class, $student, $row);

            Audit::record(
                'student_enrollment.created',
                self::subject($school, $student),
                null,
                [
                    'class' => $class->name,
                    'academic_year' => $academicYear,
                    'started_on' => $enrollment->started_on->toDateString(),
                    'status' => $enrollment->status->value,
                    'match' => $match->result->value,
                ],
                $row['confirmation_source'] ?? null,
            );

            return StudentMatch::matched($student);
        });
    }

    /**
     * Ubah identitas siswa (nama, NIS, NISN). NIS juga disalin ke keikutsertaan karena dipakai pencocokan per sekolah.
     *
     * @param  array{name: string, nis?: string|null, nisn?: string|null}  $data
     */
    public static function updateIdentity(StudentEnrollment $enrollment, array $data): Student
    {
        return DB::transaction(function () use ($enrollment, $data) {
            $student = $enrollment->student;
            $before = $student->only(['name', 'nis', 'nisn']);
            $before['nis'] = $enrollment->nis;

            $student->forceFill([
                'name' => trim($data['name']),
                'normalized_name' => NameNormalizer::normalize($data['name']),
                'nis' => NameNormalizer::blankToNull($data['nis'] ?? null),
                'nisn' => NameNormalizer::blankToNull($data['nisn'] ?? null),
            ])->save();

            $enrollment->forceFill(['nis' => $student->nis])->save();

            Audit::record(
                'student.updated',
                self::subject($enrollment->school, $student),
                $before,
                ['name' => $student->name, 'nis' => $student->nis, 'nisn' => $student->nisn],
            );

            return $student;
        });
    }

    /**
     * Siswa yang aktif mengikuti pembelajaran pada tanggal tertentu (AC-AD-02.7, AC-ADM-02.15).
     * Dipakai daftar hadir, penilaian, dan rekap agar siswa semester 1 tidak terhitung di semester 2.
     *
     * @return Collection<int, StudentEnrollment>
     */
    public static function activeOn(SchoolClass $class, CarbonInterface $date): mixed
    {
        // Status Keluar tidak disaring di sini: scope activeOn sudah memakai withdrawn_on, sehingga siswa
        // yang keluar tetap muncul pada tanggal sebelum ia berhenti (AC-ADM-02.14).
        return StudentEnrollment::query()
            ->where('school_class_id', $class->id)
            ->activeOn($date)
            ->with('student')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function createStudent(array $row): Student
    {
        return Student::query()->forceCreate([
            'name' => trim($row['name']),
            'normalized_name' => NameNormalizer::normalize($row['name']),
            'nis' => NameNormalizer::blankToNull($row['nis'] ?? null),
            'nisn' => NameNormalizer::blankToNull($row['nisn'] ?? null),
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function createEnrollment(
        School $school,
        string $academicYear,
        SchoolClass $class,
        Student $student,
        array $row,
    ): StudentEnrollment {
        // Tanggal mulai ikut wajib (AC-AD-02.2); divalidasi FormRequest dan StudentImport.
        $startedOn = $row['started_on'];

        return StudentEnrollment::query()->forceCreate([
            'student_id' => $student->id,
            'school_id' => $school->id,
            'academic_year' => $academicYear,
            'school_class_id' => $class->id,
            'nis' => NameNormalizer::blankToNull($row['nis'] ?? null),
            'started_on' => $startedOn,
            // Baris yang tadinya ditahan lalu diputuskan Admin tetap Tervalidasi karena
            // masalahnya sudah selesai; status PendingValidation dipakai alur impor nanti.
            'status' => EnrollmentStatus::Validated,
            'confirmation_source' => $row['confirmation_source'] ?? null,
        ]);
    }

    private static function assertClassBelongs(School $school, string $academicYear, SchoolClass $class): void
    {
        if ($class->school_id !== $school->id || $class->academic_year !== $academicYear) {
            throw ApiException::validation('Kelas bukan milik sekolah dan tahun ajaran ini.', [
                'school_class_id' => ['Pilih kelas milik sekolah dan tahun ajaran yang sama.'],
            ]);
        }
    }

    /**
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(School $school, Student $student): array
    {
        return [
            'type' => (new School)->getMorphClass(),
            'id' => $school->id,
            'label' => $school->name.' — siswa '.$student->name,
        ];
    }
}
