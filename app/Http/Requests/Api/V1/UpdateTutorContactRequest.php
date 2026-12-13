<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Tutor\TutorProfiles;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTutorContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::Tentor;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($this->user()->id)],
            // Mengganti surel (identitas masuk) memerlukan kata sandi.
            'current_password' => [Rule::requiredIf(fn () => mb_strtolower((string) $this->input('email')) !== $this->user()->email), 'nullable', 'current_password'],
        ];

        // Data yang hanya diubah Admin ditolak, bukan diabaikan diam-diam.
        foreach (TutorProfiles::ADMIN_ONLY as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['phone' => 'telepon', 'email' => 'surel', 'current_password' => 'kata sandi saat ini'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['*.prohibited' => 'Data ini hanya dapat diubah Admin.'];
    }
}
