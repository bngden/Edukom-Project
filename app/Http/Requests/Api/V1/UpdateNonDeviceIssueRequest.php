<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\NonDeviceIssueStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Perkembangan kendala: status Ditangani atau Selesai; Selesai wajib tindakan akhir (AC-AD-10.4).
 */
class UpdateNonDeviceIssueRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([NonDeviceIssueStatus::InProgress->value, NonDeviceIssueStatus::Resolved->value])],
            'note' => ['nullable', 'string', 'max:2000'],
            'action' => ['nullable', 'string', 'max:2000'],
            'final_action' => ['required_if:status,resolved', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Pilih status penanganan.',
            'status.in' => 'Pilih Ditangani atau Selesai.',
            'final_action.required_if' => 'Tindakan akhir wajib diisi untuk status Selesai.',
        ];
    }
}
