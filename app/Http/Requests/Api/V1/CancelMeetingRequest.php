<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\MeetingCancelCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Batalkan Pertemuan: kategori, uraian alasan, dan hasil koordinasi dengan sekolah wajib (AC-AD-09.3).
 */
class CancelMeetingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(MeetingCancelCategory::class)],
            'reason' => ['required', 'string', 'max:1000'],
            'coordination_result' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['category' => 'kategori', 'reason' => 'uraian alasan', 'coordination_result' => 'hasil koordinasi'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'Pilih kategori pembatalan.',
            'category.Illuminate\Validation\Rules\Enum' => 'Kategori pembatalan tidak dikenal.',
            'reason.required' => 'Tulis uraian alasan pembatalan.',
            'coordination_result.required' => 'Tulis hasil koordinasi dengan sekolah.',
        ];
    }
}
