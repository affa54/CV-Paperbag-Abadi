<?php

namespace App\Policies;

use App\Enums\RoleCode;
use App\Models\BahanBaku;
use App\Models\User;

class BahanBakuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            RoleCode::PIMPINAN,
            RoleCode::ASISTEN_PIMPINAN,
            RoleCode::KEPALA_PRODUKSI,
            RoleCode::KEPALA_GUDANG,
            RoleCode::PETUGAS_GUDANG,
        );
    }

    public function create(User $user): bool
    {
        return $user->hasRole(RoleCode::KEPALA_GUDANG);
    }

    public function update(User $user, BahanBaku $bahan): bool
    {
        return $user->hasRole(RoleCode::KEPALA_GUDANG);
    }
}
