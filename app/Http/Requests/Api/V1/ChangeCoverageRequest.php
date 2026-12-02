<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ChangeCoverageRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_ids' => ['present', 'array'],
            'class_ids.*' => ['integer'],
            // Tanggal berlaku boleh mundur (AC-ADM-03.6).
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['class_ids' => 'cakupan kelas', 'effective_from' => 'tanggal berlaku', 'reason' => 'alasan'];
    }
}
