<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Access\UserAccounts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserAccountRequest extends FormRequest
{
    protected $errorBag = 'create';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'role' => ['required', Rule::in(array_map(fn ($r) => $r->value, UserAccounts::CREATABLE))],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nama', 'email' => 'surel', 'phone' => 'kontak', 'role' => 'peran'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['email.unique' => 'Surel ini sudah dipakai akun lain.', 'role.in' => 'Admin hanya membuat akun Kurir atau Teknisi.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }
}
