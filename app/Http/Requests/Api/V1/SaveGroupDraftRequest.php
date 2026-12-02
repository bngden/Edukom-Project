<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class SaveGroupDraftRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'placements' => ['present', 'array'],
            'placements.*.student_id' => ['required', 'integer', 'distinct'],
            'placements.*.learning_group_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return GroupRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return GroupRules::messages();
    }
}
