<?php

namespace Tests\Feature;

use App\Models\KategoriCacat;
use App\Models\Produk;
use App\Models\SpkProduksi;
use App\Models\TahapProduksi;
use App\Models\User;
use App\Services\HandoverService;
use App\Services\QcService;
use App\Services\ReworkService;
use App\Services\SpkService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ProductionAndQcModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_role_boundaries_in_production_and_qc(): void
    {
        $adminPenjualan = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $operator = User::query()->where('email', 'operator@paperbagabadi.test')->firstOrFail();
        $produk = Produk::query()->firstOrFail();
        $spk = SpkProduksi::query()->firstOrFail();
        $pengajuan = $spk->pengajuanQc()->firstOrFail();

        // Admin Penjualan tidak dapat menerbitkan SPK
        $this->actingAs($adminPenjualan)->post(route('produksi.spk.restock.store'), [
            'produk_id' => $produk->id,
            'jumlah_target' => 100,
            'prioritas' => 'normal',
            'tanggal_target_selesai' => now()->addDays(5)->toDateString(),
            'tahap_ids' => [1],
        ])->assertForbidden();

        // Operator tidak dapat menetapkan hasil QC
        $this->actingAs($operator)->post(route('qc.inspect.store', $pengajuan), [
            'qty_diperiksa' => 10,
            'qty_lolos' => 10,
            'qty_gagal' => 0,
        ])->assertForbidden();
    }

    public function test_operator_cannot_update_unassigned_stage(): void
    {
        $operator2 = User::factory()->forRole(\App\Enums\RoleCode::OPERATOR_PRODUKSI)->create();
        $spk = SpkProduksi::query()->firstOrFail();
        $tahap = $spk->tahapan->firstOrFail();

        $this->actingAs($operator2)->post(route('produksi.operator.progres', $tahap), [
            'waktu_mulai' => now()->toDateTimeString(),
            'qty_dikerjakan' => 10,
            'qty_selesai' => 10,
        ])->assertForbidden();
    }

    public function test_qc_validation_rework_permanent_defect_and_handover_guards(): void
    {
        $kepalaProduksi = User::query()->where('email', 'kepala.produksi@paperbagabadi.test')->firstOrFail();
        $operator = User::query()->where('email', 'operator@paperbagabadi.test')->firstOrFail();
        $stafQc = User::query()->where('email', 'qc@paperbagabadi.test')->firstOrFail();
        $produk = Produk::query()->where('kode_produk', 'PB-KRF-M')->firstOrFail();

        $spkService = app(SpkService::class);
        $qcService = app(QcService::class);
        $reworkService = app(ReworkService::class);
        $handoverService = app(HandoverService::class);

        $spk = $spkService->issueSpkRestock($produk, [
            'jumlah_target' => 100,
            'prioritas' => 'normal',
            'tanggal_target_selesai' => now()->addDays(3)->toDateString(),
        ], TahapProduksi::query()->where('wajib_default', true)->pluck('id')->all(), $kepalaProduksi);

        $tahapLipat = $spk->tahapan->firstWhere('titik_qc_kode', 'qc_pelipatan');
        $tahapPraPacking = $spk->tahapan->firstWhere('titik_qc_kode', 'qc_pra_packing');

        // Belum ada QC Pra-Packing -> serah terima ditolak
        try {
            $handoverService->submitHandover($spk, null, $operator);
            $this->fail('Seharusnya serah terima tanpa QC Pra-Packing ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Pra-Packing', $e->getMessage());
        }

        // Lolos + gagal tidak sama dengan diperiksa -> ditolak
        $qcrLipat = $qcService->submitForQc($tahapLipat, 100, null, $operator);
        try {
            $qcService->recordInspection($qcrLipat, [
                'qty_diperiksa' => 100,
                'qty_lolos' => 80,
                'qty_gagal' => 10,
            ], null, $stafQc);
            $this->fail('Seharusnya jumlah lolos + gagal tidak cocok ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('wajib sama', $e->getMessage());
        }

        // Pemeriksaan valid: 90 lolos, 10 gagal
        $pemLipat = $qcService->recordInspection($qcrLipat, [
            'qty_diperiksa' => 100,
            'qty_lolos' => 90,
            'qty_gagal' => 10,
        ], null, $stafQc);

        $rework = $pemLipat->rework()->firstOrFail();

        // Pra-packing lolos 90 pcs, namun masih ada rework terbuka -> serah terima harus terhambat!
        $qcrPra = $qcService->submitForQc($tahapPraPacking, 90, null, $operator);
        $qcService->recordInspection($qcrPra, [
            'qty_diperiksa' => 90,
            'qty_lolos' => 90,
            'qty_gagal' => 0,
        ], null, $stafQc);

        try {
            $handoverService->submitHandover($spk, null, $operator);
            $this->fail('Rework terbuka seharusnya menghambat penyerahan.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('rework', $e->getMessage());
        }

        // Selesaikan rework via keputusan rusak permanen (tidak menambah hasil baik)
        $cacat = KategoriCacat::query()->firstOrFail();
        $rusak = $qcService->submitPermanentDefect($pemLipat, [
            'rework_id' => $rework->id,
            'kategori_cacat_id' => $cacat->id,
            'qty_rusak' => 10,
            'alasan' => 'Kertas sobek tidak dapat diperbaiki',
        ], null, $stafQc);
        $qcService->decidePermanentDefect($rusak, 'disetujui', 'Disetujui rusak permanen', $kepalaProduksi);

        $spk->refresh();
        $this->assertSame(90, $spk->jumlah_selesai_baik);
        $this->assertSame(10, $spk->jumlah_rusak_permanen);

        // Sekarang serah terima berhasil 1x, dan pengajuan ulang kedua kali ditolak!
        $serah = $handoverService->submitHandover($spk, 'Hasil baik 90 pcs', $operator);
        $this->assertSame(90, $serah->detailSerahTerima->sum('qty_diajukan'));

        $this->expectException(RuntimeException::class);
        $handoverService->submitHandover($spk, 'Pengajuan duplikat', $operator);
    }

    public function test_kepala_produksi_can_schedule_spk_with_simple_dates(): void
    {
        $kepalaProduksi = User::query()->where('email', 'kepala.produksi@paperbagabadi.test')->firstOrFail();
        $spk = SpkProduksi::query()->firstOrFail();

        $this->actingAs($kepalaProduksi)->post(route('produksi.spk.schedule', $spk), [
            'rencana_mulai' => now()->toDateString(),
            'rencana_selesai' => now()->addDays(3)->toDateString(),
            'catatan' => 'Jadwal sederhana',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('jadwal_produksi', [
            'spk_produksi_id' => $spk->id,
            'catatan' => 'Jadwal sederhana',
        ]);
    }
}
