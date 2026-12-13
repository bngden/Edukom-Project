<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class DecideCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['decision' => ['required', 'in:accepted,rejected,info_requested'], 'note' => ['required', 'string', 'max:2000'], 'corrected_check_out' => ['nullable', 'regex:/^\d{1,2}[:.]\d{2}$/']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['decision' => 'keputusan', 'note' => 'catatan', 'corrected_check_out' => 'jam pulang koreksi'];
    }
}
