<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class RenameLearningGroupRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'min:1', 'max:50']];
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
