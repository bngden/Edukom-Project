<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramTargetRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::enum(Semester::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['academic_year' => 'tahun ajaran', 'semester' => 'semester'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['academic_year.regex' => 'Tahun ajaran ditulis dengan format 2026/2027.'];
    }
}
