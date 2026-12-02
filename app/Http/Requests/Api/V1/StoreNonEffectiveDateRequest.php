<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreNonEffectiveDateRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return CalendarRules::nonEffectiveDate();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CalendarRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return CalendarRules::messages();
    }
}
