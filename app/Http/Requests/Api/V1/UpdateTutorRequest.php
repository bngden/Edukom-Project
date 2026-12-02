<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTutorRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return TutorRules::rules($this->route('tutor')?->id);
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
