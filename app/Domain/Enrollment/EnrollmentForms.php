<?php

namespace App\Domain\Enrollment;

use App\Domain\Audit\Audit;
use App\Domain\School\Schools;
use App\Exceptions\ApiException;
use App\Models\EnrollmentForm;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Aksi Admin atas formulir peserta dari sekolah (AC-ADM-02.1, 02.2).
 */
class EnrollmentForms
{
    private const AUDITED = ['academic_year', 'received_at', 'reference', 'note', 'supersedes_id'];

    /** Folder penyimpanan berkas formulir di disk bawaan. */
    private const DIR = 'enrollment-forms';

    /**
     * Formulir baru atau formulir perbaikan. Formulir lama tidak diubah (AC-ADM-02.2).
     *
     * @param  array{academic_year: string, received_at: string, class_ids: list<int>, reference?: string|null, note?: string|null, supersedes_id?: int|null}  $data
     */
    public static function create(School $school, array $data, ?UploadedFile $file = null): EnrollmentForm
    {
        return DB::transaction(function () use ($school, $data, $file) {
            Schools::assertActive($school);

            // Minimal satu berkas atau satu referensi formulir (AC-ADM-02.1).
            if ($file === null && blank($data['reference'] ?? null)) {
                throw ApiException::validation('Formulir wajib memuat berkas atau referensi.', [
                    'reference' => ['Isi referensi formulir bila berkas tidak diunggah.'],
                ]);
            }

            $classes = self::resolveClasses($school, $data['academic_year'], $data['class_ids']);
            $supersedes = self::resolveSupersedes($school, $data['academic_year'], $data['supersedes_id'] ?? null);

            $path = null;

            if ($file !== null) {
                $path = $file->store(self::DIR);

                if ($path === false) {
                    throw ApiException::conflict('Berkas formulir gagal disimpan.');
                }

                DB::afterRollBack(fn () => Storage::delete($path));
            }

            $form = EnrollmentForm::query()->forceCreate([
                'school_id' => $school->id,
                'academic_year' => $data['academic_year'],
                'received_at' => $data['received_at'],
                'supersedes_id' => $supersedes?->id,
                'file_path' => $path,
                'original_name' => $file?->getClientOriginalName(),
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $form->classes()->sync($classes->modelKeys());

            Audit::record(
                $supersedes === null ? 'enrollment_form.created' : 'enrollment_form.corrected',
                self::subject($form, $school),
                null,
                [...$form->only(self::AUDITED), 'classes' => $classes->pluck('name')->all()],
            );

            return $form->load('classes');
        });
    }

    /**
     * Kelas yang hilang dibanding formulir yang diperbaiki. Siswa aktif di kelas itu perlu
     * dikonfirmasi keluar oleh Admin (AC-ADM-02.16) — usulannya ditampilkan, tidak dijalankan otomatis.
     *
     * @return Collection<int, SchoolClass>
     */
    public static function removedClasses(EnrollmentForm $form): Collection
    {
        $form->loadMissing(['classes', 'supersedes.classes']);

        if ($form->supersedes === null) {
            return new Collection;
        }

        $kept = $form->classes->modelKeys();

        return $form->supersedes->classes->reject(fn (SchoolClass $c) => in_array($c->id, $kept, true))->values();
    }

    /**
     * Semua kelas wajib milik sekolah dan tahun ajaran yang sama.
     *
     * @param  list<int>  $classIds
     * @return Collection<int, SchoolClass>
     */
    private static function resolveClasses(School $school, string $academicYear, array $classIds): Collection
    {
        $classes = SchoolClass::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->whereKey($classIds)
            ->get();

        if ($classes->count() !== count(array_unique($classIds))) {
            throw ApiException::validation('Ada kelas yang tidak terdaftar pada sekolah dan tahun ajaran ini.', [
                'class_ids' => ['Pilih kelas milik sekolah dan tahun ajaran yang sama.'],
            ]);
        }

        return $classes;
    }

    private static function resolveSupersedes(School $school, string $academicYear, ?int $supersedesId): ?EnrollmentForm
    {
        if ($supersedesId === null) {
            return null;
        }

        $old = EnrollmentForm::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->find($supersedesId);

        if ($old === null) {
            throw ApiException::validation('Formulir yang diperbaiki tidak ditemukan pada sekolah dan tahun ajaran ini.', [
                'supersedes_id' => ['Pilih formulir milik sekolah dan tahun ajaran yang sama.'],
            ]);
        }

        return $old;
    }

    /**
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(EnrollmentForm $form, School $school): array
    {
        return [
            'type' => (new School)->getMorphClass(),
            'id' => $school->id,
            'label' => $school->name.' — formulir '.$form->academic_year,
        ];
    }
}
