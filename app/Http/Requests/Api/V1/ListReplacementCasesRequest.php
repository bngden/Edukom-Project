<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListReplacementCasesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(['open', 'all', ...array_map(fn ($s) => $s->value, ReplacementStatus::cases())])],
            'cause' => ['nullable', Rule::enum(ReplacementCause::class)],
            'tutor_id' => ['nullable', 'integer'], 'school_id' => ['nullable', 'integer'],
        ];
    }
}
