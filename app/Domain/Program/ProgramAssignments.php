<?php

namespace App\Domain\Program;

use App\Domain\Audit\Audit;
use App\Domain\School\Schools;
use App\Enums\EnrollmentStatus;
use App\Exceptions\ApiException;
use App\Models\Program;
use App\Models\ProgramAssignment;
use App\Models\ProgramAssignmentClass;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Aksi Admin atas penetapan program pada sekolah dan semester (AD-03).
 */
class ProgramAssignments
{
    /**
     * Tetapkan program pada sekolah + tahun ajaran + semester, beserta cakupan kelasnya.
     *
     * @param  array{academic_year: string, semester: string, class_ids?: list<int>, coordination_note?: string|null, effective_from?: string|null}  $data
     */
    public static function create(School $school, Program $program, array $data): ProgramAssignment
    {
        return DB::transaction(function () use ($school, $program, $data) {
            Schools::assertActive($school);

            // Program nonaktif tidak dapat dipilih pada penetapan baru (AC-ADM-03.1).
            if (! $program->is_active) {
                throw ApiException::conflict('Program sudah nonaktif dan tidak dapat ditetapkan.', [], 'PROGRAM_INACTIVE');
            }

            $exists = ProgramAssignment::query()
                ->where('program_id', $program->id)
                ->where('school_id', $school->id)
                ->where('academic_year', $data['academic_year'])
                ->where('semester', $data['semester'])
                ->exists();

            if ($exists) {
                throw ApiException::conflict(
                    'Program ini sudah ditetapkan pada sekolah dan semester tersebut.',
                    [],
                    'ASSIGNMENT_EXISTS',
                );
            }

            $assignment = ProgramAssignment::query()->forceCreate([
                'program_id' => $program->id,
                'school_id' => $school->id,
                'academic_year' => $data['academic_year'],
                'semester' => $data['semester'],
                'coordination_note' => $data['coordination_note'] ?? null,
            ]);

            $classes = self::resolveClasses($assignment, $program, $data['class_ids'] ?? []);
            $from = $data['effective_from'] ?? today()->toDateString();

            foreach ($classes as $class) {
                ProgramAssignmentClass::query()->forceCreate([
                    'program_assignment_id' => $assignment->id,
                    'school_class_id' => $class->id,
                    'effective_from' => $from,
                ]);
            }

            Audit::record('program_assignment.created', self::subject($assignment, $school, $program), null, [
                'academic_year' => $assignment->academic_year,
                'semester' => $assignment->semester->value,
                'classes' => $classes->pluck('name')->all(),
            ]);

            return $assignment->load('coverage.schoolClass');
        });
    }

    /**
     * Ubah cakupan dengan tanggal berlaku; kelas lama ditutup, bukan dihapus (AC-ADM-03.6).
     * Tanggal berlaku boleh mundur.
     *
     * @param  list<int>  $classIds  cakupan baru (lengkap)
     */
    public static function changeCoverage(School $school, ProgramAssignment $assignment, array $classIds, string $effectiveFrom, ?string $reason = null): ProgramAssignment
    {
        // Penetapan milik sekolah lain diperlakukan seperti tidak ada (sama dengan scoped binding).
        if ($assignment->school_id !== $school->id) {
            throw (new ModelNotFoundException)->setModel(ProgramAssignment::class, [$assignment->id]);
        }

        return DB::transaction(function () use ($assignment, $classIds, $effectiveFrom, $reason) {
            $assignment = $assignment->newQuery()->lockForUpdate()->with(['school', 'program', 'coverage'])->findOrFail($assignment->id);
            $target = self::resolveClasses($assignment, $assignment->program, $classIds);

            $date = CarbonImmutable::parse($effectiveFrom)->startOfDay();
            $before = $assignment->classesOn($date)->pluck('name')->all();

            $current = $assignment->coverage->filter(fn (ProgramAssignmentClass $c) => $c->isActiveOn($date));
            $keep = $target->modelKeys();

            // Kelas yang keluar dari cakupan: ditutup sejak tanggal berlaku.
            foreach ($current as $row) {
                if (! in_array($row->school_class_id, $keep, true)) {
                    $row->forceFill(['removed_from' => $date->toDateString()])->save();
                }
            }

            // Kelas yang masuk: baris baru sejak tanggal berlaku.
            $existing = $current->pluck('school_class_id')->all();

            foreach ($target as $class) {
                if (! in_array($class->id, $existing, true)) {
                    ProgramAssignmentClass::query()->forceCreate([
                        'program_assignment_id' => $assignment->id,
                        'school_class_id' => $class->id,
                        'effective_from' => $date->toDateString(),
                    ]);
                }
            }

            $assignment->load('coverage.schoolClass');

            Audit::record(
                'program_assignment.coverage_changed',
                self::subject($assignment, $assignment->school, $assignment->program),
                ['classes' => $before],
                ['classes' => $assignment->classesOn($date)->pluck('name')->all(), 'effective_from' => $date->toDateString()],
                $reason,
            );

            return $assignment;
        });
    }

    /**
     * Jumlah peserta program pada tanggal tertentu: siswa tervalidasi di kelas yang tercakup,
     * dihitung satu kali walau tercakup lewat lebih dari satu kelas (AC-ADM-03.4).
     */
    public static function participantCountOn(ProgramAssignment $assignment, ?CarbonInterface $date = null): int
    {
        $day = ($date ?? today())->toImmutable()->startOfDay();
        $classIds = $assignment->classesOn($day)->modelKeys();

        if ($classIds === []) {
            return 0;
        }

        return StudentEnrollment::query()
            ->whereIn('school_class_id', $classIds)
            ->where('status', EnrollmentStatus::Validated)
            ->activeOn($day)
            ->distinct()
            ->count('student_id');
    }

    /**
     * Kelas wajib milik sekolah dan tahun ajaran penetapan, serta tingkatnya termasuk sasaran
     * program (AC-ADM-03.2).
     *
     * @param  list<int>  $classIds
     * @return Collection<int, SchoolClass>
     */
    private static function resolveClasses(ProgramAssignment $assignment, Program $program, array $classIds): mixed
    {
        $ids = array_values(array_unique($classIds));

        $classes = SchoolClass::query()
            ->where('school_id', $assignment->school_id)
            ->where('academic_year', $assignment->academic_year)
            ->whereKey($ids)
            ->get();

        if ($classes->count() !== count($ids)) {
            throw ApiException::validation('Ada kelas yang bukan milik sekolah atau tahun ajaran penetapan ini.', [
                'class_ids' => ['Pilih kelas milik sekolah dan tahun ajaran yang sama.'],
            ]);
        }

        $outOfRange = $classes->reject(fn (SchoolClass $c) => $program->coversGrade($c->grade));

        if ($outOfRange->isNotEmpty()) {
            throw ApiException::validation(
                'Kelas '.$outOfRange->pluck('name')->join(', ').' di luar tingkat sasaran program ('.$program->gradeLabel().').',
                ['class_ids' => ['Tingkat kelas harus berada dalam tingkat sasaran program.']],
            );
        }

        return $classes;
    }

    /**
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(ProgramAssignment $assignment, School $school, Program $program): array
    {
        return [
            'type' => (new School)->getMorphClass(),
            'id' => $school->id,
            'label' => $school->name.' — '.$program->code.' '.$assignment->periodLabel(),
        ];
    }
}
