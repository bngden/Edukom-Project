<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Saringan daftar laporan Pertemuan untuk Owner (OW-06).
 */
class ListOwnerReportsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(['verified', 'needs_revision', 'submitted', 'all'])],
            'school_id' => ['nullable', 'integer'],
            'tutor_id' => ['nullable', 'integer'],
        ];
    }
}
