<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ReadinessStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Koreksi status kesiapan: status baru dan alasan wajib (AC-AD-10.3).
 */
class CorrectReadinessRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ReadinessStatus::class)->only(ReadinessStatus::correctable())],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Pilih status kesiapan.',
            'status.Illuminate\Validation\Rules\Enum' => 'Pilih Belum Siap, Sebagian Siap, atau Siap.',
            'reason.required' => 'Tulis alasan koreksi.',
        ];
    }
}
