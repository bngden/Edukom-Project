<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class PeriodActionRequest extends FormRequest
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
        return ['month' => ['required', 'date_format:Y-m'], 'reason' => ['nullable', 'string', 'max:2000'], 'note' => ['nullable', 'string', 'max:2000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['month' => 'bulan', 'reason' => 'alasan', 'note' => 'catatan'];
    }
}
