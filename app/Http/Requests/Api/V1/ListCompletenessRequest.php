<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListCompletenessRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::enum(Semester::class)],
            'school_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['complete', 'incomplete'])],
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
