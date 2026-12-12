<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ReasonRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
