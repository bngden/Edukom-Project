<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\AssessmentKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssessmentActivityRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $update = $this->route('assessmentActivity') !== null;
        $req = $update ? 'sometimes' : 'required';

        return [
            'name' => [$req, 'string', 'max:150'],
            'school_id' => $update ? ['prohibited'] : ['required', 'integer', 'exists:schools,id'],
            'program_id' => $update ? ['prohibited'] : ['required', 'integer', 'exists:programs,id'],
            'kind' => [$req, Rule::enum(AssessmentKind::class)],
            'is_required' => ['sometimes', 'boolean'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'meeting_ids' => ['sometimes', 'array', 'max:200'],
            'meeting_ids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nama kegiatan', 'school_id' => 'sekolah', 'program_id' => 'program', 'kind' => 'jenis penilaian', 'date_from' => 'tanggal awal', 'date_to' => 'tanggal akhir', 'meeting_ids' => 'Pertemuan'];
    }
}
