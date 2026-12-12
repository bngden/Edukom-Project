<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListAssessmentActivitiesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['school_id' => ['nullable', 'integer'], 'program_id' => ['nullable', 'integer'], 'status' => ['nullable', Rule::in(['active', 'inactive'])]];
    }
}
