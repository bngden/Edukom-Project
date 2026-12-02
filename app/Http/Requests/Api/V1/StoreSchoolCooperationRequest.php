<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreSchoolCooperationRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...CooperationRules::rules(),
            'mou' => ['nullable', ...CooperationRules::mouFileRule()],
            'mou_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CooperationRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return CooperationRules::messages();
    }
}
