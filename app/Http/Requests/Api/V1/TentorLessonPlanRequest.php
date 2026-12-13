<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class TentorLessonPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::Tentor;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['content' => ['required', 'string', 'min:3', 'max:5000']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['content' => 'materi rencana'];
    }
}
