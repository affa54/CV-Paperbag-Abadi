<?php

namespace Database\Factories;

use App\Enums\RoleCode;
use App\Models\Divisi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $divisi = Divisi::query()->first() ?? Divisi::create([
            'kode' => 'MANAJEMEN',
            'nama' => 'Manajemen',
            'is_active' => true,
        ]);

        $role = Role::query()->first() ?? Role::create([
            'kode' => RoleCode::ADMIN_PENJUALAN->value,
            'nama' => RoleCode::ADMIN_PENJUALAN->label(),
            'dashboard_route' => RoleCode::ADMIN_PENJUALAN->dashboardRoute(),
            'urutan' => 3,
            'is_active' => true,
        ]);

        return [
            'divisi_id' => $divisi->id,
            'role_id' => $role->id,
            'kode_pegawai' => 'PEG-'.strtoupper(Str::random(6)),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password123'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function forRole(RoleCode $roleCode): static
    {
        return $this->state(function () use ($roleCode) {
            $divisi = Divisi::query()->firstOrCreate(
                ['kode' => $roleCode->divisiKode()],
                ['nama' => ucfirst(strtolower($roleCode->divisiKode())), 'is_active' => true]
            );

            $role = Role::query()->firstOrCreate(
                ['kode' => $roleCode->value],
                [
                    'nama' => $roleCode->label(),
                    'dashboard_route' => $roleCode->dashboardRoute(),
                    'deskripsi' => $roleCode->deskripsi(),
                    'is_active' => true,
                ]
            );

            return [
                'divisi_id' => $divisi->id,
                'role_id' => $role->id,
            ];
        });
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
