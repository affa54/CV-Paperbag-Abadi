<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_renders_and_public_register_is_disabled(): void
    {
        $this->get('/login')->assertOk()->assertSee('CV Paperbag Abadi')
            ->assertViewHas('demoAccounts', fn ($accounts) => $accounts->isEmpty())
            ->assertDontSee('data-account=', false);
        $this->get('/register')->assertNotFound();
        $account = User::where('email', 'penjualan@paperbagabadi.test')->sole();
        $this->assertTrue(Hash::check('password123', $account->password));
        $this->post('/login', ['email' => $account->email, 'password' => 'sandi-uji-keliru'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_unauthenticated_user_cannot_access_any_role_dashboard(): void
    {
        foreach (RoleCode::cases() as $roleCode) {
            $this->get(route($roleCode->dashboardRoute()))
                ->assertRedirect(route('login'));
        }
    }

    public function test_each_role_redirects_to_own_dashboard_and_is_blocked_from_others(): void
    {
        $emailMap = [
            RoleCode::PIMPINAN->value => 'pimpinan@paperbagabadi.test',
            RoleCode::ASISTEN_PIMPINAN->value => 'asisten@paperbagabadi.test',
            RoleCode::ADMIN_PENJUALAN->value => 'penjualan@paperbagabadi.test',
            RoleCode::KEPALA_PRODUKSI->value => 'kepala.produksi@paperbagabadi.test',
            RoleCode::OPERATOR_PRODUKSI->value => 'operator@paperbagabadi.test',
            RoleCode::STAF_QC->value => 'qc@paperbagabadi.test',
            RoleCode::KEPALA_GUDANG->value => 'kepala.gudang@paperbagabadi.test',
            RoleCode::PETUGAS_GUDANG->value => 'petugas.gudang@paperbagabadi.test',
        ];

        foreach (RoleCode::cases() as $roleCode) {
            $loginResponse = $this->post('/login', [
                'email' => $emailMap[$roleCode->value],
                'password' => 'password123',
            ]);

            $loginResponse->assertRedirect(route($roleCode->dashboardRoute()));

            // Own dashboard returns 200 and displays role label in sidebar
            $this->get(route($roleCode->dashboardRoute()))
                ->assertOk()
                ->assertSee($roleCode->label());

            // Other 7 role dashboards MUST return 403 Forbidden
            foreach (RoleCode::cases() as $otherRole) {
                if ($otherRole === $roleCode) {
                    continue;
                }

                $this->get(route($otherRole->dashboardRoute()))
                    ->assertForbidden();
            }

            $this->post('/logout')->assertRedirect(route('login'));
        }
    }

    public function test_login_and_logout_write_audit_logs(): void
    {
        $user = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard.penjualan'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'role_kode' => RoleCode::ADMIN_PENJUALAN->value,
            'action' => 'login',
        ]);

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertEquals(
            1,
            AuditLog::query()->where('user_id', $user->id)->where('action', 'logout')->count()
        );
    }

    public function test_inactive_user_cannot_login_or_continue_session(): void
    {
        $inactive = User::factory()->forRole(RoleCode::OPERATOR_PRODUKSI)->inactive()->create([
            'email' => 'nonaktif@paperbagabadi.test',
        ]);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        // Active user deactivated mid-session is logged out by active.user middleware
        $active = User::query()->where('email', 'qc@paperbagabadi.test')->firstOrFail();
        $this->actingAs($active);
        $active->update(['is_active' => false]);

        $this->get(route('dashboard.qc'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_authorization_gates_enforce_role_boundaries(): void
    {
        $pimpinan = User::query()->where('email', 'pimpinan@paperbagabadi.test')->firstOrFail();
        $asisten = User::query()->where('email', 'asisten@paperbagabadi.test')->firstOrFail();
        $penjualan = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $kepalaProduksi = User::query()->where('email', 'kepala.produksi@paperbagabadi.test')->firstOrFail();
        $operator = User::query()->where('email', 'operator@paperbagabadi.test')->firstOrFail();
        $qc = User::query()->where('email', 'qc@paperbagabadi.test')->firstOrFail();
        $petugasGudang = User::query()->where('email', 'petugas.gudang@paperbagabadi.test')->firstOrFail();

        $this->assertTrue(Gate::forUser($asisten)->allows('manage-pricing'));
        $this->assertFalse(Gate::forUser($qc)->allows('manage-pricing'));
        $this->assertFalse(Gate::forUser($penjualan)->allows('manage-pricing'));

        $this->assertTrue(Gate::forUser($qc)->allows('perform-qc'));
        $this->assertFalse(Gate::forUser($operator)->allows('perform-qc'));

        $this->assertTrue(Gate::forUser($kepalaProduksi)->allows('manage-spk'));
        $this->assertFalse(Gate::forUser($penjualan)->allows('manage-spk'));

        $this->assertTrue(Gate::forUser($asisten)->allows('approve-pr'));
        $this->assertFalse(Gate::forUser($petugasGudang)->allows('approve-pr'));

        $this->assertTrue(Gate::forUser($pimpinan)->allows('view-management-reports'));
        $this->assertFalse(Gate::forUser($pimpinan)->allows('manage-sales'));
        $this->assertFalse(Gate::forUser($pimpinan)->allows('execute-warehouse-operations'));
    }
}
