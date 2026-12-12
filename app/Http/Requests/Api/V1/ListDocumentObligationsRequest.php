<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDocumentObligationsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tutor_id' => ['nullable', 'integer'],
            'school_id' => ['nullable', 'integer'],
            'document_type_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['active', 'cancelled'])],
            'academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'],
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
