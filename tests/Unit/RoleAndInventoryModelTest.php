<?php

namespace Tests\Unit;

use App\Enums\RoleCode;
use App\Models\Divisi;
use App\Models\KategoriCacat;
use App\Models\LokasiPenyimpanan;
use App\Models\Persediaan;
use App\Models\Role;
use App\Models\Satuan;
use App\Models\TahapProduksi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAndInventoryModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_code_enum_defines_all_eight_unique_roles_and_routes(): void
    {
        $cases = RoleCode::cases();
        $this->assertCount(8, $cases);

        $routes = array_map(fn (RoleCode $r) => $r->dashboardRoute(), $cases);
        $this->assertCount(8, array_unique($routes));
    }

    public function test_persediaan_calculates_stok_tersedia_correctly(): void
    {
        $persediaan = new Persediaan([
            'stok_fisik' => 100,
            'stok_layak' => 90,
            'stok_teralokasi' => 35,
            'stok_karantina' => 10,
        ]);

        $this->assertSame(55.0, $persediaan->stok_tersedia);

        $overAllocated = new Persediaan([
            'stok_layak' => 20,
            'stok_teralokasi' => 30,
        ]);

        $this->assertSame(0.0, $overAllocated->stok_tersedia);
    }

    public function test_database_seeder_populates_foundation_tables(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, Divisi::query()->count());
        $this->assertSame(8, Role::query()->count());
        $this->assertSame(8, User::query()->count());
        $this->assertSame(7, Satuan::query()->count());
        $this->assertSame(6, LokasiPenyimpanan::query()->count());
        $this->assertSame(5, TahapProduksi::query()->count());
        $this->assertSame(6, KategoriCacat::query()->count());
    }
}
