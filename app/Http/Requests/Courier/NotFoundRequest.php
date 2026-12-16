<?php

namespace App\Http\Requests\Courier;

use Illuminate\Foundation\Http\FormRequest;

class NotFoundRequest extends FormRequest
{
    use AuthorizesOwnAssignment;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:3', 'max:500']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['reason.required' => 'Alasan unit tidak ditemukan wajib diisi.', 'reason.min' => 'Alasan terlalu singkat.'];
    }
}
