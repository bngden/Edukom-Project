<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespondObjectionRequest extends FormRequest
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
        return ['decision' => ['required', Rule::in(['request_info', 'reject', 'accept'])], 'note' => ['required', 'string', 'max:2000'], 'amount' => ['nullable', 'integer', 'required_if:decision,accept', 'not_in:0']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['decision' => 'keputusan', 'note' => 'catatan', 'amount' => 'nominal usulan'];
    }
}
