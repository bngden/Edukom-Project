<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayrollPaymentRequest extends FormRequest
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
        return ['month' => ['required', 'date_format:Y-m'], 'tutor_id' => ['required', 'integer', 'exists:tutors,id'], 'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'amount' => ['nullable', 'integer', 'min:1'],
            'method' => ['required', Rule::in(['cash', 'transfer'])], 'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'], 'proof_note' => ['nullable', 'string', 'max:255']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['month' => 'bulan', 'tutor_id' => 'tentor', 'paid_on' => 'tanggal pembayaran', 'amount' => 'nominal', 'method' => 'cara pembayaran', 'proof' => 'bukti pembayaran', 'proof_note' => 'catatan bukti'];
    }
}
