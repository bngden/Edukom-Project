<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class PayrollBulkTransferRequest extends FormRequest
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
        return ['month' => ['required', 'date_format:Y-m'], 'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'items' => ['required', 'array', 'min:1'], 'items.*.tutor_id' => ['required', 'integer', 'distinct', 'exists:tutors,id'],
            'items.*.amount' => ['nullable', 'integer', 'min:1'], 'proof_note' => ['nullable', 'string', 'max:255']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['month' => 'bulan', 'paid_on' => 'tanggal pembayaran', 'items' => 'daftar tentor', 'items.*.tutor_id' => 'tentor', 'items.*.amount' => 'nominal'];
    }
}
