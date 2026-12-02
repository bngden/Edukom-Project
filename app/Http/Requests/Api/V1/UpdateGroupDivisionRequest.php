<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGroupDivisionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...GroupRules::basics(), 'repropose' => ['sometimes', 'boolean']];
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
