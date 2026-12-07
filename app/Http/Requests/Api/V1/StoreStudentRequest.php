<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Nama, kelas, dan tanggal mulai ikut wajib; NIS dan NISN opsional (AC-AD-02.2).
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'school_class_id' => ['required', 'integer'],
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            // Teks, bukan angka, agar nol di depan tidak hilang (AC-ADM-02.4).
            'nis' => ['nullable', 'string', 'max:30'],
            'nisn' => ['nullable', 'string', 'max:30'],
            'started_on' => ['required', 'date_format:Y-m-d'],
            // Keputusan Admin atas baris yang ditahan (AC-AD-02.3, 02.4).
            'decision' => ['nullable', Rule::in(['use_existing', 'create_new'])],
            'confirmation_source' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama siswa',
            'school_class_id' => 'kelas',
            'academic_year' => 'tahun ajaran',
            'started_on' => 'tanggal mulai ikut',
            'confirmation_source' => 'sumber konfirmasi sekolah',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['academic_year.regex' => 'Tahun ajaran harus berformat 2026/2027.'];
    }
}
