<?php

namespace App\Policies;

use App\Enums\RoleCode;
use App\Models\Penjualan;
use App\Models\User;

class PenjualanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(RoleCode::PIMPINAN, RoleCode::ASISTEN_PIMPINAN, RoleCode::ADMIN_PENJUALAN);
    }

    public function view(User $user, Penjualan $penjualan): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(RoleCode::ADMIN_PENJUALAN);
    }

    public function update(User $user, Penjualan $penjualan): bool
    {
        return $user->hasRole(RoleCode::ADMIN_PENJUALAN);
    }
}
