<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreProgramAssignmentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', new Enum(Semester::class)],
            'class_ids' => ['array'],
            'class_ids.*' => ['integer'],
            'effective_from' => ['nullable', 'date_format:Y-m-d'],
            'coordination_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'program_id' => 'program',
            'academic_year' => 'tahun ajaran',
            'semester' => 'semester',
            'class_ids' => 'cakupan kelas',
            'coordination_note' => 'hasil koordinasi',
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
