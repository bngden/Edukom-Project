<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreProgramRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ProgramRules::rules();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ProgramRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ProgramRules::messages();
    }
}
