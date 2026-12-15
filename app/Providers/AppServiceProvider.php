<?php

namespace App\Providers;

use App\Enums\RoleCode;
use App\Events\CrossDivisionAlert;
use App\Listeners\DispatchCrossDivisionAlert;
use App\Models\BahanBaku;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\User;
use App\Policies\BahanBakuPolicy;
use App\Policies\PelangganPolicy;
use App\Policies\PenjualanPolicy;
use App\Policies\ProdukPolicy;
use App\Policies\SupplierPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerAuthorizationGates();

        Gate::policy(Pelanggan::class, PelangganPolicy::class);
        Gate::policy(Penjualan::class, PenjualanPolicy::class);
        Gate::policy(Produk::class, ProdukPolicy::class);
        Gate::policy(BahanBaku::class, BahanBakuPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Event::listen(CrossDivisionAlert::class, DispatchCrossDivisionAlert::class);
    }

    protected function registerAuthorizationGates(): void
    {
        Gate::define('access-pimpinan-dashboard', fn (User $user) => $user->hasRole(RoleCode::PIMPINAN));
        Gate::define('access-asisten-dashboard', fn (User $user) => $user->hasRole(RoleCode::ASISTEN_PIMPINAN));
        Gate::define('access-penjualan-dashboard', fn (User $user) => $user->hasRole(RoleCode::ADMIN_PENJUALAN));
        Gate::define('access-produksi-dashboard', fn (User $user) => $user->hasRole(RoleCode::KEPALA_PRODUKSI));
        Gate::define('access-operator-dashboard', fn (User $user) => $user->hasRole(RoleCode::OPERATOR_PRODUKSI));
        Gate::define('access-qc-dashboard', fn (User $user) => $user->hasRole(RoleCode::STAF_QC));
        Gate::define('access-gudang-dashboard', fn (User $user) => $user->hasRole(RoleCode::KEPALA_GUDANG));
        Gate::define('access-petugas-gudang-dashboard', fn (User $user) => $user->hasRole(RoleCode::PETUGAS_GUDANG));

        // Kewenangan lintas modul utama
        Gate::define('manage-users', fn (User $user) => $user->hasRole(RoleCode::ASISTEN_PIMPINAN));
        Gate::define('manage-pricing', fn (User $user) => $user->hasRole(RoleCode::ASISTEN_PIMPINAN, RoleCode::PIMPINAN));
        Gate::define('approve-pricing', fn (User $user) => $user->hasRole(RoleCode::PIMPINAN));
        Gate::define('approve-pr', fn (User $user) => $user->hasRole(RoleCode::ASISTEN_PIMPINAN));
        Gate::define('approve-stock-adjustment', fn (User $user) => $user->hasRole(RoleCode::ASISTEN_PIMPINAN));
        Gate::define('verify-payment', fn (User $user) => $user->hasRole(RoleCode::ASISTEN_PIMPINAN));

        Gate::define('manage-sales', fn (User $user) => $user->hasRole(RoleCode::ADMIN_PENJUALAN));
        Gate::define('manage-spk', fn (User $user) => $user->hasRole(RoleCode::KEPALA_PRODUKSI));
        Gate::define('decide-permanent-defect', fn (User $user) => $user->hasRole(RoleCode::KEPALA_PRODUKSI));
        Gate::define('execute-production-task', fn (User $user) => $user->hasRole(RoleCode::OPERATOR_PRODUKSI));
        Gate::define('perform-qc', fn (User $user) => $user->hasRole(RoleCode::STAF_QC));
        Gate::define('manage-warehouse-procurement', fn (User $user) => $user->hasRole(RoleCode::KEPALA_GUDANG));
        Gate::define('execute-warehouse-operations', fn (User $user) => $user->hasRole(RoleCode::PETUGAS_GUDANG));
        Gate::define('view-management-reports', fn (User $user) => $user->hasRole(RoleCode::PIMPINAN, RoleCode::ASISTEN_PIMPINAN));
    }
}
