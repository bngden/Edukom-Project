<?php

namespace App\Domain\Tutor;

use App\Domain\Audit\Audit;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Profil Tentor oleh Tentor sendiri (AC-TN-19.2): hanya kontak (telepon dan surel).
 * Alamat domisili, titik lokasi, dan rekening bank hanya diubah Admin (AD-05).
 */
class TutorProfiles
{
    /** Kolom yang tidak boleh diubah Tentor. */
    public const ADMIN_ONLY = ['name', 'code', 'address', 'latitude', 'longitude', 'bank_name', 'bank_account_number', 'bank_account_holder'];

    /**
     * @param  array{phone?: string|null, email?: string}  $data
     */
    public static function updateContact(Tutor $tutor, User $user, array $data): Tutor
    {
        return DB::transaction(function () use ($tutor, $user, $data) {
            $before = ['Telepon' => $tutor->phone, 'Surel' => $tutor->email];

            $email = array_key_exists('email', $data) ? mb_strtolower(trim($data['email'])) : $tutor->email;
            $tutor->forceFill(['phone' => $data['phone'] ?? null, 'email' => $email])->save();

            // Surel tentor adalah identitas masuk; dijaga sama dengan akun penggunanya.
            if ($user->email !== $email) {
                $user->forceFill(['email' => $email])->save();
            }
            $user->forceFill(['phone' => $tutor->phone])->save();

            Audit::record('tutor.contact_updated', $tutor, $before, ['Telepon' => $tutor->phone, 'Surel' => $tutor->email]);

            return $tutor;
        });
    }
}
