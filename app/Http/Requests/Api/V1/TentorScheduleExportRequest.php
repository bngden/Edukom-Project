<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Role;
use App\Enums\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TentorScheduleExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::Tentor;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'school_id' => ['required', 'integer'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::enum(Semester::class)],
            'format' => ['required', 'in:print,csv'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['school_id' => 'sekolah', 'academic_year' => 'tahun ajaran', 'semester' => 'semester', 'format' => 'format'];
    }
}
