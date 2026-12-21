<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class TentorAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::Tentor;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'activity_id' => ['required', 'integer'],
            'entries' => ['required', 'array', 'min:1', 'max:500'],
            'entries.*.student_id' => ['required', 'integer'],
            'entries.*.score' => ['nullable', 'integer', 'between:0,100'],
            'entries.*.note' => ['nullable', 'string', 'max:1000'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'entries.*.score.integer' => 'Nilai harus bilangan bulat 0–100.',
            'entries.*.score.between' => 'Nilai harus bilangan bulat 0–100.',
        ];
    }
}
