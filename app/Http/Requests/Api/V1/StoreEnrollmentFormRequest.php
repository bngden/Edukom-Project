<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreEnrollmentFormRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'received_at' => ['required', 'date_format:Y-m-d'],
            'class_ids' => ['required', 'array', 'min:1'],
            'class_ids.*' => ['integer'],
            // Formulir perbaikan merujuk formulir lama (AC-ADM-02.2).
            'supersedes_id' => ['nullable', 'integer'],
            // Minimal satu berkas atau satu referensi; diperiksa di EnrollmentForms::create.
            'form_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,csv,txt', 'max:10240'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'academic_year' => 'tahun ajaran',
            'received_at' => 'tanggal penerimaan',
            'class_ids' => 'kelas yang ikut',
            'supersedes_id' => 'formulir yang diperbaiki',
            'form_file' => 'berkas formulir',
            'reference' => 'referensi formulir',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year.regex' => 'Tahun ajaran harus berformat 2026/2027.',
            'class_ids.min' => 'Pilih minimal satu kelas yang ikut.',
        ];
    }
}
