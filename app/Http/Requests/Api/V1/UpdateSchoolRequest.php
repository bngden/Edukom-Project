<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return SchoolRules::rules($this->route('school')?->id);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return SchoolRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return SchoolRules::messages();
    }
}
