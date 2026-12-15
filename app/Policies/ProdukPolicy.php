<?php

namespace App\Policies;

use App\Enums\RoleCode;
use App\Models\Produk;
use App\Models\User;

class ProdukPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            RoleCode::PIMPINAN,
            RoleCode::ASISTEN_PIMPINAN,
            RoleCode::ADMIN_PENJUALAN,
            RoleCode::KEPALA_PRODUKSI,
            RoleCode::KEPALA_GUDANG,
        );
    }

    public function create(User $user): bool
    {
        return $user->hasRole(RoleCode::ASISTEN_PIMPINAN, RoleCode::ADMIN_PENJUALAN);
    }

    public function update(User $user, Produk $produk): bool
    {
        return $user->hasRole(RoleCode::ASISTEN_PIMPINAN, RoleCode::ADMIN_PENJUALAN);
    }
}
