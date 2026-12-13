<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodRecapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['month' => ['nullable', 'date_format:Y-m'], 'tutor_id' => ['nullable', 'integer'], 'school_id' => ['nullable', 'integer'], 'status' => ['nullable', Rule::enum(AttendanceStatus::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['month' => 'bulan', 'tutor_id' => 'tentor', 'school_id' => 'sekolah', 'status' => 'status'];
    }
}
