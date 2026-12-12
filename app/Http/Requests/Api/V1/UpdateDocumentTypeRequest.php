<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentTypeRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:80'],
            'due_days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'criteria' => ['sometimes', 'array', 'min:1', 'max:20'],
            'criteria.*' => ['string', 'max:200'],
            'accepted_extensions' => ['sometimes', 'array', 'min:1', 'max:10'],
            'accepted_extensions.*' => ['string', 'regex:/^\.?[A-Za-z0-9]{2,5}$/'],
            'is_bonus_requirement' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'apply_to_existing' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nama', 'due_days' => 'tenggat', 'criteria' => 'kriteria', 'criteria.*' => 'kriteria', 'accepted_extensions' => 'jenis berkas', 'accepted_extensions.*' => 'jenis berkas', 'reason' => 'alasan', 'status' => 'status', 'academic_year' => 'tahun ajaran', 'semester' => 'semester'];
    }
}
