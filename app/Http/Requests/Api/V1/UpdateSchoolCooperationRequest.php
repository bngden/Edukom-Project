<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolCooperationRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return CooperationRules::rules();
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
