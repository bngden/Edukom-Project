<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreTutorRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return TutorRules::rules();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return TutorRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return TutorRules::messages();
    }
}
