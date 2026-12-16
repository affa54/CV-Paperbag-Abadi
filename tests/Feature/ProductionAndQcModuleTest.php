<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Models\BahanBaku;
use App\Models\KategoriCacat;
use App\Models\Mesin;
use App\Models\Produk;
use App\Models\SpkProduksi;
use App\Models\TahapProduksi;
use App\Models\User;
use App\Services\BomService;
use App\Services\HandoverService;
use App\Services\QcService;
use App\Services\ReworkService;
use App\Services\SpkService;
use App\Services\WarehouseService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ExpoScenarioSeeder;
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
        $operator2 = User::factory()->forRole(RoleCode::OPERATOR_PRODUKSI)->create();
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

        ExpoScenarioSeeder::supply($spk, $kepalaProduksi, $operator, User::where('email', 'petugas.gudang@paperbagabadi.test')->sole());
        $preparation = $spk->tahapan->first();
        $spkService->assignOperators($preparation, [$operator->id], null, $kepalaProduksi);
        $preparation->progresProduksi()->create(['operator_id' => $operator->id, 'waktu_mulai' => now()->subHours(2), 'qty_dikerjakan' => 100, 'qty_selesai' => 100]);
        $tahapLipat = $spk->tahapan->firstWhere('titik_qc_kode', 'qc_pelipatan');
        $tahapPraPacking = $spk->tahapan->firstWhere('titik_qc_kode', 'qc_pra_packing');
        foreach ([$tahapLipat, $tahapPraPacking] as $stage) {
            $spkService->assignOperators($stage, [$operator->id], null, $kepalaProduksi);
        }

        // Belum ada QC Pra-Packing -> serah terima ditolak
        try {
            $handoverService->submitHandover($spk, null, $operator);
            $this->fail('Seharusnya serah terima tanpa QC Pra-Packing ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Pra-Packing', $e->getMessage());
        }

        // Lolos + gagal tidak sama dengan diperiksa -> ditolak
        $tahapLipat->progresProduksi()->create(['operator_id' => $operator->id, 'waktu_mulai' => now()->subHour(), 'waktu_selesai' => now(), 'qty_dikerjakan' => 100, 'qty_selesai' => 100]);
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
            'kategori_cacat_id' => KategoriCacat::firstOrFail()->id,
            'catatan' => 'Periksa sambungan lem',
            'tindakan_disarankan' => 'rework',
            'dugaan_penyebab' => 'Proses lipat',
            'instruksi_perbaikan' => 'Lipat kembali',
        ], null, $stafQc);

        $rework = $pemLipat->rework()->firstOrFail();

        // Pra-packing lolos 90 pcs, namun masih ada rework terbuka -> serah terima harus terhambat!
        $rope = $spk->tahapan->firstWhere('titik_qc_kode', 'qc_penalian');
        $spkService->assignOperators($rope, [$operator->id], null, $kepalaProduksi);
        $rope->progresProduksi()->create(['operator_id' => $operator->id, 'waktu_mulai' => now()->subHour(), 'qty_dikerjakan' => 90, 'qty_selesai' => 90]);
        $ropeQc = $qcService->submitForQc($rope, 90, null, $operator);
        $qcService->recordInspection($ropeQc, ['qty_diperiksa' => 90, 'qty_lolos' => 90, 'qty_gagal' => 0], null, $stafQc);
        $tahapPraPacking->progresProduksi()->create(['operator_id' => $operator->id, 'waktu_mulai' => now()->subHour(), 'waktu_selesai' => now(), 'qty_dikerjakan' => 90, 'qty_selesai' => 90]);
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
        $machine = Mesin::where('status', 'aktif')->firstOrFail();
        $first = $spk->tahapan->firstOrFail();
        $this->actingAs($kepalaProduksi)->post(route('produksi.spk.schedule', $spk), [
            'rencana_mulai' => now()->toDateString(),
            'rencana_selesai' => now()->addDays(3)->toDateString(),
            'catatan' => 'Jadwal sederhana',
            'mesin_per_tahap' => [$first->id => $machine->id],
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('spk_produksi', [
            'id' => $spk->id, 'catatan_jadwal' => 'Jadwal sederhana', 'jadwal_status' => 'terjadwal',
            'dijadwalkan_oleh' => $kepalaProduksi->id, 'rencana_mulai' => today()->setHour(8),
            'rencana_selesai' => today()->addDays(3)->setHour(17),
        ]);
        $previous = today()->setHour(8);
        foreach ($spk->refresh()->tahapan as $stage) {
            $this->assertSame('terjadwal', $stage->jadwal_status);
            $this->assertTrue($previous->equalTo($stage->jadwal_mulai));
            $this->assertTrue($stage->jadwal_selesai->gt($stage->jadwal_mulai));
            $previous = $stage->jadwal_selesai;
        }
        $this->assertTrue($previous->equalTo($spk->rencana_selesai));
        $this->assertDatabaseHas('alokasi_mesin', ['mesin_id' => $machine->id, 'spk_tahap_id' => $first->id,
            'mulai' => $first->refresh()->jadwal_mulai, 'selesai' => $first->jadwal_selesai, 'status' => 'dialokasikan']);
        $assigned = SpkProduksi::whereKeyNot($spk->id)->firstOrFail();
        $this->post(route('produksi.spk.schedule', $assigned), [
            'rencana_mulai' => today()->toDateString(), 'rencana_selesai' => today()->addDays(3)->toDateString(),
        ])->assertSessionHas('error', fn ($msg) => str_contains($msg, 'operator bertabrakan'));
        $this->assertNull($assigned->refresh()->rencana_mulai);
        $other = app(SpkService::class)->issueSpkRestock($spk->produk, [
            'jumlah_target' => 200, 'prioritas' => 'normal', 'tanggal_target_selesai' => today()->addDays(3),
        ], $spk->tahapan->pluck('tahap_produksi_id')->all(), $kepalaProduksi);
        $stage = $other->tahapan->firstOrFail();
        $this->post(route('produksi.spk.schedule', $other), [
            'rencana_mulai' => today()->toDateString(), 'rencana_selesai' => today()->addDays(2)->toDateString(),
            'mesin_per_tahap' => [$stage->id => $machine->id],
        ])->assertSessionHas('error', fn ($msg) => str_contains($msg, 'mesin bertabrakan'));
        $this->assertNull($other->refresh()->rencana_mulai);
        $this->assertNull($stage->refresh()->jadwal_mulai);
        $this->assertDatabaseMissing('alokasi_mesin', ['spk_tahap_id' => $stage->id]);
    }

    public function test_spk_show_renders_and_submits_handover_and_material_return_forms(): void
    {
        $kepalaProduksi = User::query()->where('email', 'kepala.produksi@paperbagabadi.test')->firstOrFail();
        $operator = User::query()->where('email', 'operator@paperbagabadi.test')->firstOrFail();
        $stafQc = User::query()->where('email', 'qc@paperbagabadi.test')->firstOrFail();
        $pimpinan = User::query()->where('email', 'pimpinan@paperbagabadi.test')->firstOrFail();
        $petugasGudang = User::query()->where('email', 'petugas.gudang@paperbagabadi.test')->firstOrFail();

        $produk = Produk::query()->where('kode_produk', 'PB-KRF-M')->firstOrFail();
        $bahan = BahanBaku::query()->firstOrFail();
        $praPacking = TahapProduksi::query()->where('kode_tahap', 'PRA_PACKING')->firstOrFail();

        $spkService = app(SpkService::class);
        $spk = $spkService->issueSpkRestock($produk, [
            'jumlah_target' => 25,
            'prioritas' => 'normal',
            'tanggal_target_selesai' => now()->addDays(3)->toDateString(),
        ], [$praPacking->id], $kepalaProduksi);

        app(BomService::class)->saveBom($spk, [
            ['bahan_baku_id' => $bahan->id, 'kebutuhan_per_unit' => 0.2, 'toleransi_persen' => 0],
        ], null, $kepalaProduksi);
        $detailBom = $spk->fresh('bomAktif.detailBom')->bomAktif->detailBom->firstOrFail();
        $permintaan = app(BomService::class)->createMaterialRequest($spk, [[
            'bahan_baku_id' => $bahan->id,
            'detail_bom_id' => $detailBom->id,
            'qty_diminta' => 5,
        ]], today()->toDateString(), null, $kepalaProduksi);

        app(WarehouseService::class)->issueMaterials($permintaan, [[
            'detail_permintaan_bahan_id' => $permintaan->detailPermintaan()->sole()->id,
            'qty_diserahkan' => 5,
        ]], $operator->name, null, $petugasGudang);

        $tahap = $spk->tahapan()->sole();
        $spkService->assignOperators($tahap, [$operator->id], null, $kepalaProduksi);
        $tahap->progresProduksi()->create([
            'operator_id' => $operator->id,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now(),
            'qty_dikerjakan' => 25,
            'qty_selesai' => 25,
        ]);
        $pengajuan = app(QcService::class)->submitForQc($tahap, 25, null, $operator);
        app(QcService::class)->recordInspection($pengajuan, [
            'qty_diperiksa' => 25,
            'qty_lolos' => 25,
            'qty_gagal' => 0,
        ], null, $stafQc);

        $detailPenyerahan = $permintaan->fresh('penyerahanBahan.detailPenyerahan')->penyerahanBahan->firstOrFail()->detailPenyerahan->firstOrFail();

        // Operator melihat tombol Detail SPK, filter tab tugas, dan lipatan acuan kerja pada halaman tugasnya
        $this->actingAs($operator)->get(route('produksi.operator.tasks'))
            ->assertOk()
            ->assertSee(route('produksi.spk.show', $spk))
            ->assertSee('Siap Dikerjakan (')
            ->assertSee('Lihat acuan kerja')
            ->assertSee('Kembalikan sisa bahan');

        $this->actingAs($operator)->get(route('produksi.spk.show', $spk))
            ->assertOk()
            ->assertSee('Langkah 4: Ajukan Serah Terima ke Gudang')
            ->assertSee('Ajukan Serah Terima ke Gudang')
            ->assertSee('Kirim Pengembalian Sisa Bahan');

        // Pimpinan hanya melihat riwayat (read-only), tidak melihat form pengajuan
        $this->actingAs($pimpinan)->get(route('produksi.spk.show', $spk))
            ->assertOk()
            ->assertDontSee('Ajukan Serah Terima ke Gudang')
            ->assertDontSee('Kirim Pengembalian Sisa Bahan');

        // Kepala Produksi dapat melihat dan mengajukan Serah Terima Hasil dan Pengembalian Sisa Bahan dari Detail SPK
        $this->actingAs($kepalaProduksi)->get(route('produksi.spk.show', $spk))
            ->assertOk()
            ->assertSee('Langkah 4: Ajukan Serah Terima ke Gudang')
            ->assertSee('Ajukan Serah Terima ke Gudang')
            ->assertSee('Kirim Pengembalian Sisa Bahan');

        $this->actingAs($kepalaProduksi)->post(route('produksi.spk.serah-terima', $spk), [
            'catatan' => 'Siap masuk gudang',
        ])->assertSessionHas('status');

        $this->actingAs($kepalaProduksi)->post(route('produksi.spk.pengembalian-bahan', $spk), [
            'catatan' => 'Sisa tidak terpakai',
            'items' => [[
                'detail_penyerahan_bahan_id' => $detailPenyerahan->id,
                'qty_diajukan' => 2,
            ]],
        ])->assertSessionHas('status');

        $this->actingAs($kepalaProduksi)->get(route('produksi.spk.show', $spk->fresh()))
            ->assertOk()
            ->assertDontSee('Ajukan Serah Terima ke Gudang')
            ->assertSee('Langkah 4: Menunggu Konfirmasi Gudang')
            ->assertSee('STP-')
            ->assertSee('KMB-');
    }

    public function test_qc_summary_and_permanent_defect_dropdown_filters_ineligible_rework(): void
    {
        $kepalaProduksi = User::query()->where('email', 'kepala.produksi@paperbagabadi.test')->firstOrFail();
        $operator = User::query()->where('email', 'operator@paperbagabadi.test')->firstOrFail();
        $stafQc = User::query()->where('email', 'qc@paperbagabadi.test')->firstOrFail();

        $produk = Produk::query()->where('kode_produk', 'PB-KRF-M')->firstOrFail();
        $bahan = BahanBaku::query()->firstOrFail();
        $praPacking = TahapProduksi::query()->where('kode_tahap', 'PRA_PACKING')->firstOrFail();

        $spkService = app(SpkService::class);
        $bomService = app(BomService::class);
        $qcService = app(QcService::class);

        $spk = $spkService->issueSpkRestock($produk, [
            'jumlah_target' => 20,
            'prioritas' => 'normal',
            'tanggal_target_selesai' => now()->addDays(4)->toDateString(),
        ], [$praPacking->id], $kepalaProduksi);

        $bomService->saveBom($spk, [
            ['bahan_baku_id' => $bahan->id, 'kebutuhan_per_unit' => 1, 'toleransi_persen' => 0],
        ], null, $kepalaProduksi);
        $detailBom = $spk->fresh('bomAktif.detailBom')->bomAktif->detailBom->firstOrFail();
        $permintaan = $bomService->createMaterialRequest($spk, [[
            'bahan_baku_id' => $bahan->id,
            'detail_bom_id' => $detailBom->id,
            'qty_diminta' => 20,
        ]], today()->toDateString(), null, $kepalaProduksi);
        app(WarehouseService::class)->issueMaterials($permintaan, [[
            'detail_permintaan_bahan_id' => $permintaan->detailPermintaan()->sole()->id,
            'qty_diserahkan' => 20,
        ]], $operator->name, null, User::query()->where('email', 'petugas.gudang@paperbagabadi.test')->firstOrFail());

        $tahap = $spk->tahapan()->sole();
        $spkService->assignOperators($tahap, [$operator->id], null, $kepalaProduksi);
        $tahap->progresProduksi()->create([
            'operator_id' => $operator->id,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now(),
            'qty_dikerjakan' => 20,
            'qty_selesai' => 20,
        ]);

        $qcr = $qcService->submitForQc($tahap, 20, null, $operator);
        $pemGagal = $qcService->recordInspection($qcr, [
            'qty_diperiksa' => 20,
            'qty_lolos' => 15,
            'qty_gagal' => 5,
            'kategori_cacat_id' => KategoriCacat::query()->firstOrFail()->id,
            'dugaan_penyebab' => 'Lem lepas',
            'tindakan_disarankan' => 'rework',
            'instruksi_perbaikan' => 'Lem ulang',
            'catatan' => '5 pcs lepas',
        ], null, $stafQc);

        $this->actingAs($stafQc)->get(route('qc.index'))
            ->assertOk()
            ->assertSee('Tingkat Lolos QC');

        $this->actingAs($stafQc)->get(route('qc.rusak-permanen.index'))
            ->assertOk()
            ->assertSee($pemGagal->nomor_pemeriksaan_qc)
            ->assertSee('Sisa bisa diajukan: 5 pcs');

        // Begitu seluruh 5 pcs diajukan QC Ulang (status rework menjadi siap_qc_ulang),
        // pemeriksaan tersebut dikeluarkan dari pilihan modal rusak permanen sampai QC Ulang selesai
        app(ReworkService::class)->recordAndSubmitReQc($pemGagal->rework()->sole(), [
            'qty_diperbaiki' => 5,
            'tindakan_perbaikan' => 'Sudah diperbaiki semua',
        ], $operator);

        $this->actingAs($stafQc)->get(route('qc.rusak-permanen.index'))
            ->assertOk()
            ->assertDontSee($pemGagal->nomor_pemeriksaan_qc.' —');
    }
}
