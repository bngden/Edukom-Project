<?php

namespace App\Domain\Notification;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class Recipients
{
    /**
     * @return Collection<int, User>
     */
    public static function owners(): Collection
    {
        return self::active(Role::Owner);
    }

    /**
     * @return Collection<int, User>
     */
    public static function admins(): Collection
    {
        return self::active(Role::Admin);
    }

    /**
     * Semua Teknisi aktif (TK-04.3); Teknisi nonaktif tidak menerima.
     *
     * @return Collection<int, User>
     */
    public static function technicians(): Collection
    {
        return self::active(Role::Teknisi);
    }

    /**
     * @return Collection<int, User>
     */
    private static function active(Role $role): Collection
    {
        return User::query()->select(['id', 'name', 'role'])->where('role', $role)->active()->get();
    }
}
