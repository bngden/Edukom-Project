<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreGroupDivisionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'class_ids' => ['required', 'array', 'min:1'],
            'class_ids.*' => ['integer', 'distinct'],
            ...GroupRules::basics(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return GroupRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return GroupRules::messages();
    }
}
