<?php

namespace App\Http\Requests\Technician;

use Illuminate\Foundation\Http\FormRequest;

class StartTicketRequest extends FormRequest
{
    protected $errorBag = 'mulai';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['started_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['started_at' => 'tanggal mulai'];
    }
}
