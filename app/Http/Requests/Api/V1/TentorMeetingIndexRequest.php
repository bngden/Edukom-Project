<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class TentorMeetingIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::Tentor;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['from' => 'tanggal awal', 'to' => 'tanggal akhir'];
    }
}
