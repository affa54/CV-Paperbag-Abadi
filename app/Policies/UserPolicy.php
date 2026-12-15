<?php

namespace App\Policies;

use App\Enums\RoleCode;
use App\Models\User;

class UserPolicy
{
    public function manage(User $user): bool
    {
        return $user->hasRole(RoleCode::ASISTEN_PIMPINAN);
    }
}
