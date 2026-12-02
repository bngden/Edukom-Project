<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Semester;
use Illuminate\Validation\Rules\Enum;

/**
 * Aturan validasi bersama AD-04: data dasar pembagian, perubahan keanggotaan, dan rencana sesi.
 */
class GroupRules
{
    /**
     * L, S, B wajib bilangan bulat ≥ 1 (AC-ADM-04.1).
     *
     * @return array<string, list<mixed>>
     */
    public static function basics(): array
    {
        return [
            'laptops_per_group' => ['required', 'integer', 'min:1', 'max:500'],
            'students_per_laptop' => ['required', 'integer', 'min:1', 'max:10'],
            'max_members' => ['required', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'academic_year' => 'tahun ajaran',
            'class_ids' => 'kelas',
            'laptops_per_group' => 'laptop per kelompok',
            'students_per_laptop' => 'siswa per laptop',
            'max_members' => 'batas peserta per kelompok',
            'placements' => 'penempatan',
            'effective_from' => 'tanggal berlaku',
            'student_id' => 'siswa',
            'learning_group_id' => 'kelompok',
            'reason' => 'alasan',
            'name' => 'nama kelompok',
            'semester' => 'semester',
            'tutors_per_day' => 'tentor tersedia per hari',
            'tutors_per_session' => 'tentor per sesi',
            'laptops_available' => 'laptop layak pakai',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'academic_year.regex' => 'Tahun ajaran harus berformat 2026/2027.',
            'laptops_per_group.min' => 'Laptop per kelompok harus bilangan bulat minimal 1.',
            'students_per_laptop.min' => 'Siswa per laptop harus bilangan bulat minimal 1.',
            'max_members.min' => 'Batas peserta per kelompok harus bilangan bulat minimal 1.',
            'tutors_per_session.in' => 'Tentor per sesi hanya 1 atau 2.',
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function sessionPlan(): array
    {
        return [
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', new Enum(Semester::class)],
            'tutors_per_day' => ['required', 'integer', 'min:0', 'max:200'],
            'tutors_per_session' => ['required', 'integer', 'in:1,2'],
            'laptops_available' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }
}
