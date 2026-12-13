<?php

namespace App\Domain\Access;

use App\Domain\Audit\Audit;
use App\Models\User;

/** Profil pengguna sendiri (AC-AD-40.1): nama dan kontak; surel dan peran tidak diubah dari sini. */
class Profiles
{
    /** @param array{name: string, phone?: string|null} $data */
    public static function update(User $user, array $data): User
    {
        $before = ['Nama' => $user->name, 'Kontak' => $user->phone];
        $user->forceFill(['name' => trim($data['name']), 'phone' => $data['phone'] ?? null])->save();
        Audit::record('user.profile_updated', $user, $before, ['Nama' => $user->name, 'Kontak' => $user->phone]);

        return $user;
    }
}
