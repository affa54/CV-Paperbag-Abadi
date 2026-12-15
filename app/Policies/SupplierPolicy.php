<?php

namespace App\Policies;

use App\Enums\RoleCode;
use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            RoleCode::PIMPINAN,
            RoleCode::ASISTEN_PIMPINAN,
            RoleCode::KEPALA_GUDANG,
            RoleCode::PETUGAS_GUDANG,
        );
    }

    public function create(User $user): bool
    {
        return $user->hasRole(RoleCode::KEPALA_GUDANG);
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->hasRole(RoleCode::KEPALA_GUDANG);
    }
}
