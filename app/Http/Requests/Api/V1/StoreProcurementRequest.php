<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreProcurementRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ProcurementRules::rules(false);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ProcurementRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ProcurementRules::messages();
    }
}
