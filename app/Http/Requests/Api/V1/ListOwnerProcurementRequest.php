<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ProcurementStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListOwnerProcurementRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['status' => ['nullable', Rule::in([ProcurementStatus::Submitted->value, ProcurementStatus::Approved->value, ProcurementStatus::Rejected->value])]];
    }
}
