<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Inventory\DeviceLabels;
use Illuminate\Foundation\Http\FormRequest;

class DeviceLabelsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.DeviceLabels::MAX],
            'ids.*' => ['integer', 'distinct', 'exists:devices,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['ids' => 'perangkat', 'ids.*' => 'perangkat'];
    }

    protected function prepareForValidation(): void
    {
        // Tautan cetak memakai ?ids=1,2,3.
        if (is_string($this->query('ids'))) {
            $this->merge(['ids' => array_values(array_filter(explode(',', $this->query('ids')), 'strlen'))]);
        }
    }
}
