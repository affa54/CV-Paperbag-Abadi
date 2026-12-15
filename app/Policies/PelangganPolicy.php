<?php

namespace App\Policies;

use App\Enums\RoleCode;
use App\Models\Pelanggan;
use App\Models\User;

class PelangganPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(RoleCode::ADMIN_PENJUALAN, RoleCode::ASISTEN_PIMPINAN, RoleCode::PIMPINAN);
    }

    public function view(User $user, Pelanggan $pelanggan): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(RoleCode::ADMIN_PENJUALAN);
    }

    public function update(User $user, Pelanggan $pelanggan): bool
    {
        return $user->hasRole(RoleCode::ADMIN_PENJUALAN);
    }
}
