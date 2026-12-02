<?php

namespace App\Domain\Enrollment;

use App\Domain\Audit\Audit;
use App\Domain\Matching\NameNormalizer;
use App\Domain\School\Schools;
use App\Exceptions\ApiException;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\DB;

/**
 * Aksi Admin atas kelas per sekolah dan tahun ajaran (AC-ADM-02.3).
 */
class SchoolClasses
{
    private const AUDITED = ['academic_year', 'name', 'grade'];

    /**
     * @param  array{academic_year: string, name: string, grade: int}  $data
     */
    public static function create(School $school, array $data): SchoolClass
    {
        return DB::transaction(function () use ($school, $data) {
            Schools::assertActive($school);

            // Spasi berlebih dirapatkan agar "6 A" dan "6  A" tidak jadi dua kelas (AC-ADM-02.3).
            $name = NameNormalizer::squish($data['name']);
            self::assertNameAvailable($school, $data['academic_year'], $name);

            $class = SchoolClass::query()->forceCreate([
                'school_id' => $school->id,
                'academic_year' => $data['academic_year'],
                'name' => $name,
                'grade' => $data['grade'],
            ]);

            Audit::record('school_class.created', self::subject($class, $school), null, $class->only(self::AUDITED));

            return $class;
        });
    }

    /**
     * @param  array{name?: string, grade?: int}  $data
     */
    public static function update(SchoolClass $class, array $data): SchoolClass
    {
        return DB::transaction(function () use ($class, $data) {
            $class->loadMissing('school');

            if (isset($data['name'])) {
                $data['name'] = NameNormalizer::squish($data['name']);
                self::assertNameAvailable($class->school, $class->academic_year, $data['name'], $class->id);
            }

            $before = $class->only(array_keys($data));
            $class->update($data);
            $class->refresh();

            Audit::record('school_class.updated', self::subject($class, $class->school), $before, $class->only(array_keys($data)));

            return $class;
        });
    }

    /**
     * Hapus kelas hanya bila belum pernah dipakai keikutsertaan siswa.
     */
    public static function delete(SchoolClass $class): void
    {
        DB::transaction(function () use ($class) {
            $class = $class->newQuery()->lockForUpdate()->with('school')->findOrFail($class->id);

            if ($class->enrollments()->exists()) {
                throw ApiException::conflict('Kelas sudah memiliki siswa dan tidak dapat dihapus.', [], 'REFERENCE_IN_USE');
            }

            // Kelas yang sudah dijadwalkan, dicakup tanggal tidak efektif (AD-06), atau dibagi ke kelompok (AD-04).
            $scheduled = DB::table('schedule_agreement_classes')->where('school_class_id', $class->id)->exists()
                || DB::table('non_effective_date_targets')->where('school_class_id', $class->id)->exists()
                || DB::table('group_division_classes')->where('school_class_id', $class->id)->exists();

            if ($scheduled) {
                throw ApiException::conflict('Kelas sudah dipakai pada kesepakatan jadwal, tanggal tidak efektif, atau pembagian kelompok.', [], 'REFERENCE_IN_USE');
            }

            Audit::record('school_class.deleted', self::subject($class, $class->school), $class->only(self::AUDITED), null);
            $class->delete();
        });
    }

    private static function assertNameAvailable(School $school, string $academicYear, string $name, ?int $exceptId = null): void
    {
        $exists = SchoolClass::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->where('name', $name)
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();

        if ($exists) {
            throw ApiException::conflict(
                "Kelas \"{$name}\" sudah ada pada tahun ajaran {$academicYear}.",
                ['name' => ['Nama kelas sudah dipakai pada tahun ajaran ini.']],
                'CLASS_NAME_TAKEN',
            );
        }
    }

    /**
     * Riwayat kelas dicatat dengan subjek sekolahnya, agar seluruh riwayat satu sekolah
     * terkumpul di GET /audit-logs?subject_type=school&subject_id=.
     *
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(SchoolClass $class, School $school): array
    {
        return [
            'type' => (new School)->getMorphClass(),
            'id' => $school->id,
            'label' => $school->name.' — kelas '.$class->name.' ('.$class->academic_year.')',
        ];
    }
}
