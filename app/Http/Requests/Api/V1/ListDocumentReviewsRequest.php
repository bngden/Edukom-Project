<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDocumentReviewsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'school_id' => ['nullable', 'integer'], 'tutor_id' => ['nullable', 'integer'], 'document_type_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['submitted', 'verified', 'rejected', 'all'])],
        ];
    }
}
