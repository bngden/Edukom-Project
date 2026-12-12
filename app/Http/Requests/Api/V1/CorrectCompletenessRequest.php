<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorrectCompletenessRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tutor_id' => ['required', 'integer', 'exists:tutors,id'],
            'school_id' => ['required', 'integer', 'exists:schools,id'],
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::enum(Semester::class)],
            'status' => ['required', Rule::in(['complete', 'incomplete'])],
            'reason' => ['required', 'string', 'max:1000'],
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
