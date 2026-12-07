<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Tutor;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi profil tentor (AD-05). Kewajiban "minimal satu kontak" diperiksa di Tutors.
 */
class TutorRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(?Tutor $except = null): array
    {
        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('tutors', 'code')->ignore($except?->id)],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            // Surel wajib dan unik, juga terhadap akun lain, karena menjadi nama masuk akun Tentor (AC-AD-05.1, 05.2).
            'email' => ['required', 'email', 'max:150',
                Rule::unique('tutors', 'email')->ignore($except?->id),
                Rule::unique('users', 'email')->ignore($except?->user_id),
            ],
            'address' => ['required', 'string', 'max:255'],
            // Koordinat domisili wajib (AC-AD-05.1) dan hanya Admin yang melihat (AC-ADM-05.3).
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            // Rekening opsional saat profil dibuat (AC-ADM-05.9).
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_holder' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'code' => 'kode tentor',
            'name' => 'nama tentor',
            'phone' => 'nomor telepon',
            'email' => 'email',
            'address' => 'alamat domisili',
            'latitude' => 'lintang domisili',
            'longitude' => 'bujur domisili',
            'bank_name' => 'nama bank',
            'bank_account_number' => 'nomor rekening',
            'bank_account_holder' => 'nama pemilik rekening',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'code.unique' => 'Kode tentor sudah dipakai.',
            'email.unique' => 'Surel sudah dipakai tentor atau akun lain.',
        ];
    }
}
