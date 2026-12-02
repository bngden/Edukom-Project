<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreScheduleAgreementRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...CalendarRules::term(), ...CalendarRules::agreement()];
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
