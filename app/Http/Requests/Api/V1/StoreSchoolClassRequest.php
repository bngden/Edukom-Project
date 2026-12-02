<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreSchoolClassRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'name' => ['required', 'string', 'max:50'],
            // Tingkat 1-6 (SD), AC-ADM-02.3.
            'grade' => ['required', 'integer', 'between:1,6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['academic_year' => 'tahun ajaran', 'name' => 'nama kelas', 'grade' => 'tingkat'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year.regex' => 'Tahun ajaran harus berformat 2026/2027.',
            'grade.between' => 'Tingkat harus antara 1 dan 6.',
        ];
    }
}
