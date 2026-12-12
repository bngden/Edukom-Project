<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\NonDeviceIssueCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Catat kendala nonperangkat (AC-AD-10.4).
 */
class StoreNonDeviceIssueRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'school_id' => ['required', 'integer', Rule::exists('schools', 'id')],
            'category' => ['required', Rule::enum(NonDeviceIssueCategory::class)],
            'description' => ['required', 'string', 'max:2000'],
            'party' => ['required', 'string', 'max:255'],
            'action' => ['nullable', 'string', 'max:2000'],
            'meeting_ids' => ['required', 'array', 'min:1', 'max:50'],
            'meeting_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['school_id' => 'sekolah', 'category' => 'kategori', 'description' => 'uraian', 'party' => 'pihak terkait', 'action' => 'tindakan', 'meeting_ids' => 'Pertemuan terdampak'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'school_id.required' => 'Pilih sekolah.',
            'category.required' => 'Pilih kategori kendala.',
            'category.Illuminate\Validation\Rules\Enum' => 'Kategori kendala tidak dikenal.',
            'description.required' => 'Tulis uraian kendala.',
            'party.required' => 'Tulis pihak terkait.',
            'meeting_ids.required' => 'Pilih minimal satu Pertemuan terdampak.',
            'meeting_ids.min' => 'Pilih minimal satu Pertemuan terdampak.',
        ];
    }
}
