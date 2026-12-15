<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\DistributionAssignment;
use App\Models\User;

/**
 * Kurir hanya membuka tugas miliknya (AC-KR-01.1). Penolakan menjadi 403 dan dicatat di `access_denials`.
 */
class DistributionAssignmentPolicy
{
    public function view(User $user, DistributionAssignment $assignment): bool
    {
        return $user->role === Role::Kurir && $assignment->courier_id === $user->id;
    }
}
