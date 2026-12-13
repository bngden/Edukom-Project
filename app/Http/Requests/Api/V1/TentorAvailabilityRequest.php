<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class TentorAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::Tentor;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:40'],
            'items.*.weekday' => ['required', 'integer', 'between:1,6'],
            'items.*.starts_at' => ['required', 'date_format:H:i'],
            'items.*.ends_at' => ['required', 'date_format:H:i'],
            'items.*.valid_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'items.*.valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:items.*.valid_from'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['items' => 'ketersediaan', 'items.*.weekday' => 'hari', 'items.*.starts_at' => 'jam mulai', 'items.*.ends_at' => 'jam selesai',
            'items.*.valid_from' => 'tanggal mulai', 'items.*.valid_until' => 'tanggal akhir', 'items.*.note' => 'catatan'];
    }
}
