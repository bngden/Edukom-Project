<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class PayrollActionRequest extends FormRequest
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
        return ['month' => ['required', 'date_format:Y-m'], 'tutor_id' => ['nullable', 'integer', 'exists:tutors,id'], 'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'km' => ['nullable', 'numeric', 'gt:0', 'max:9999.9'], 'amount' => ['nullable', 'integer'], 'reason' => ['nullable', 'string', 'max:2000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['month' => 'bulan', 'tutor_id' => 'tentor', 'school_id' => 'sekolah', 'km' => 'jarak', 'amount' => 'nominal', 'reason' => 'alasan'];
    }
}
