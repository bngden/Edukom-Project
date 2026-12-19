<?php

namespace App\Http\Requests\Technician;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTicketRequest extends FormRequest
{
    protected $errorBag = 'ubah';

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
            'started_at' => ['sometimes', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'finished_at' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'cost' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:999999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['started_at' => 'tanggal mulai', 'finished_at' => 'tanggal selesai', 'cost' => 'biaya perbaikan'];
    }

    /** Isian formulir yang dikosongkan dikirim sebagai string kosong; dibaca sebagai "tidak diisi" (null), bukan 0. */
    protected function prepareForValidation(): void
    {
        $cost = $this->input('cost');
        if (is_string($cost)) {
            $this->merge(['cost' => preg_replace('/[\s.]/', '', $cost)]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['cost.integer' => 'Biaya perbaikan harus berupa angka rupiah tanpa pecahan.', 'cost.min' => 'Biaya perbaikan tidak boleh negatif.'];
    }
}
