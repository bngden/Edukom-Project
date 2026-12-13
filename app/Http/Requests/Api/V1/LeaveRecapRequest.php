<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ReplacementStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveRecapRequest extends FormRequest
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
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'tutor_id' => ['nullable', 'integer', 'exists:tutors,id'],
            'status' => ['nullable', Rule::in(array_map(fn ($s) => $s->value, ReplacementStatus::cases()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['from' => 'tanggal awal', 'to' => 'tanggal akhir', 'tutor_id' => 'tentor', 'status' => 'status'];
    }
}
