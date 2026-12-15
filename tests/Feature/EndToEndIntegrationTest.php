<?php

namespace Tests\Feature;

use App\Enums\StatusPenjualan;
use App\Enums\StatusSpk;
use App\Models\Pelanggan;
use App\Models\TahapProduksi;
use App\Models\User;
use App\Services\HandoverService;
use App\Services\QcService;
use App\Services\SalesService;
use App\Services\SpkService;
use App\Services\StockService;
use App\Services\WarehouseService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_full_custom_order_from_sales_to_customer_receipt_isolated_from_ready_stock(): void
    {
        Storage::fake('public');

        $adminPenjualan = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $kepalaProduksi = User::query()->where('email', 'kepala.produksi@paperbagabadi.test')->firstOrFail();
        $operator = User::query()->where('email', 'operator@paperbagabadi.test')->firstOrFail();
        $stafQc = User::query()->where('email', 'qc@paperbagabadi.test')->firstOrFail();
        $petugasGudang = User::query()->where('email', 'petugas.gudang@paperbagabadi.test')->firstOrFail();
        $pelanggan = Pelanggan::query()->firstOrFail();

        $salesService = app(SalesService::class);
        $spkService = app(SpkService::class);
        $qcService = app(QcService::class);
        $handoverService = app(HandoverService::class);
        $warehouseService = app(WarehouseService::class);
        $stockService = app(StockService::class);

        // 1. Pesanan Custom + Desain + Persetujuan Pelanggan + Pengesahan Penjualan
        $penjualan = $salesService->createCustomOrder([
            'pelanggan_id' => $pelanggan->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'dikirim',
            'jenis_produk' => 'Paperbag Custom Eksklusif E2E',
            'panjang_cm' => 28,
            'lebar_cm' => 12,
            'tinggi_cm' => 35,
            'spesifikasi_bahan' => 'Art Carton 260 gsm',
            'jumlah_pcs' => 120,
            'target_selesai' => now()->addDays(5)->toDateString(),
        ], UploadedFile::fake()->create('desain.pdf', 100, 'application/pdf'), $adminPenjualan);

        $salesService->recordCustomerApproval($penjualan, [
            'kanal_persetujuan' => 'whatsapp',
            'disetujui_pada' => now(),
        ], null, $adminPenjualan);

        $salesService->sahkanCustom($penjualan, $adminPenjualan);

        // 2. Kepala Produksi validasi permintaan & terbitkan SPK Custom
        $permintaan = $penjualan->detailPenjualan()->firstOrFail()->permintaanProduksi()->firstOrFail();
        $spkService->validatePermintaanCustom($permintaan, 'disetujui', 'Siap dikerjakan', $kepalaProduksi);

        $praPackingMaster = TahapProduksi::query()->where('kode_tahap', 'PRA_PACKING')->firstOrFail();
        $spk = $spkService->issueSpkCustom($permintaan, [
            'prioritas' => 'tinggi',
            'tanggal_target_selesai' => now()->addDays(4)->toDateString(),
        ], [$praPackingMaster->id], $kepalaProduksi);

        $tahapPra = $spk->tahapan->firstWhere('titik_qc_kode', 'qc_pra_packing');
        $spkService->assignOperators($tahapPra, [$operator->id], 'Kerjakan E2E', $kepalaProduksi);

        // 3. Operator ajukan QC Pra-Packing -> Staf QC meloloskan -> Serah Terima ke Gudang
        $qcr = $qcService->submitForQc($tahapPra, 120, 'Siap QC akhir', $operator);
        $qcService->recordInspection($qcr, [
            'qty_diperiksa' => 120,
            'qty_lolos' => 120,
            'qty_gagal' => 0,
        ], null, $stafQc);

        $serah = $handoverService->submitHandover($spk, 'Hasil custom lengkap 120 pcs', $operator);

        // 4. Petugas Gudang menerima hasil -> stok custom dialokasikan eksklusif ke penjualan sumber
        $warehouseService->confirmProductionHandover($serah, [[
            'detail_serah_terima_id' => $serah->detailSerahTerima->firstOrFail()->id,
            'qty_diterima' => 120,
        ]], 'Lengkap', $petugasGudang);

        $penjualan->refresh();
        $this->assertSame(StatusPenjualan::DIPROSES_GUDANG, $penjualan->status);
        $this->assertSame(1, $penjualan->alokasiStok()->where('status', 'aktif')->count());

        // Pastikan produk custom tidak masuk stok bebas jual Ready Stock
        $customPersediaan = $penjualan->alokasiStok()->firstOrFail()->persediaan;
        $this->assertSame('custom', $customPersediaan->itemPersediaan->jenis_item);
        $this->assertSame(0.0, $customPersediaan->stok_tersedia);

        // 5. Picking, Packing, Dispatch + Surat Jalan, & Penerimaan Pelanggan
        $penyiapan = $penjualan->penyiapanBarang()->with('detailPenyiapan')->firstOrFail();
        $warehouseService->updatePickingPacking($penyiapan, [[
            'detail_penyiapan_id' => $penyiapan->detailPenyiapan->firstOrFail()->id,
            'qty_diambil' => 120,
            'qty_dikemas' => 120,
        ]], 'Kemas dus', $petugasGudang);

        $pengeluaran = $warehouseService->confirmDispatch($penyiapan, [
            'tanggal_keluar' => now()->toDateString(),
            'pihak_penerima_gudang' => 'Kurir Internal',
        ], $petugasGudang);

        // Barang keluar belum otomatis selesai sebelum pelanggan menerima
        $this->assertSame(StatusPenjualan::DIKIRIM, $penjualan->fresh()->status);

        // Konfirmasi dispatch berulang harus ditolak (idempotency guard)
        try {
            $warehouseService->confirmDispatch($penyiapan->fresh(), [
                'tanggal_keluar' => now()->toDateString(),
                'pihak_penerima_gudang' => 'Kurir',
            ], $petugasGudang);
            $this->fail('Konfirmasi dispatch berulang harus ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('sudah dikonfirmasi', $e->getMessage());
        }

        // 6. Catat bukti terima pelanggan & tutup SPK
        $salesService->confirmCustomerReceipt($penjualan->pengiriman()->firstOrFail(), [
            'tanggal_diterima' => now(),
            'nama_penerima' => $pelanggan->nama,
        ], null, $adminPenjualan);

        $this->assertSame(StatusPenjualan::SELESAI, $penjualan->fresh()->status);
        $this->assertSame(0.0, (float) $customPersediaan->fresh()->stok_fisik);

        $spkService->closeSpk($spk->fresh(), 'Semua hasil diterima dan terkirim', $kepalaProduksi);
        $this->assertSame(StatusSpk::DITUTUP, $spk->fresh()->status);
    }

    public function test_reports_export_pdf_and_excel_work_for_authorized_roles(): void
    {
        $pimpinan = User::query()->where('email', 'pimpinan@paperbagabadi.test')->firstOrFail();

        $this->actingAs($pimpinan)->get(route('laporan.penjualan'))->assertOk();
        $this->actingAs($pimpinan)->get(route('laporan.penjualan', ['export' => 'pdf']))->assertOk();
        $this->actingAs($pimpinan)->get(route('laporan.penjualan', ['export' => 'excel']))->assertOk();

        $this->actingAs($pimpinan)->get(route('laporan.produksi'))->assertOk();
        $this->actingAs($pimpinan)->get(route('laporan.gudang'))->assertOk();
    }

    public function test_all_module_pages_render_cleanly_for_authorized_roles(): void
    {
        $asisten = User::query()->where('email', 'asisten@paperbagabadi.test')->firstOrFail();
        $penjualan = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $kepalaProduksi = User::query()->where('email', 'kepala.produksi@paperbagabadi.test')->firstOrFail();
        $operator = User::query()->where('email', 'operator@paperbagabadi.test')->firstOrFail();
        $qc = User::query()->where('email', 'qc@paperbagabadi.test')->firstOrFail();
        $kepalaGudang = User::query()->where('email', 'kepala.gudang@paperbagabadi.test')->firstOrFail();
        $petugasGudang = User::query()->where('email', 'petugas.gudang@paperbagabadi.test')->firstOrFail();

        $pelanggan = Pelanggan::query()->firstOrFail();
        $trx = \App\Models\Penjualan::query()->firstOrFail();
        $spk = \App\Models\SpkProduksi::query()->firstOrFail();
        $qcr = \App\Models\PengajuanQc::query()->firstOrFail();
        $pr = \App\Models\PurchaseRequisition::query()->firstOrFail();
        $itemPers = \App\Models\ItemPersediaan::query()->firstOrFail();

        $this->actingAs($asisten)->get(route('master.users.index'))->assertOk();
        $this->actingAs($asisten)->get(route('penjualan.harga.index'))->assertOk();

        $this->actingAs($penjualan)->get(route('master.pelanggan.index'))->assertOk();
        $this->actingAs($penjualan)->get(route('master.pelanggan.show', $pelanggan))->assertOk();
        $this->actingAs($penjualan)->get(route('master.produk.index'))->assertOk();
        $this->actingAs($penjualan)->get(route('penjualan.index'))->assertOk();
        $this->actingAs($penjualan)->get(route('penjualan.ready-stock.create'))->assertOk();
        $this->actingAs($penjualan)->get(route('penjualan.custom.create'))->assertOk();
        $this->actingAs($penjualan)->get(route('penjualan.show', $trx))->assertOk();

        $this->actingAs($kepalaProduksi)->get(route('produksi.permintaan.index'))->assertOk();
        $this->actingAs($kepalaProduksi)->get(route('produksi.spk.index'))->assertOk();
        $this->actingAs($kepalaProduksi)->get(route('produksi.spk.show', $spk))->assertOk();

        $this->actingAs($operator)->get(route('produksi.operator.tasks'))->assertOk();

        $this->actingAs($qc)->get(route('qc.index'))->assertOk();
        $this->actingAs($qc)->get(route('qc.show', $qcr))->assertOk();
        $this->actingAs($qc)->get(route('qc.rusak-permanen.index'))->assertOk();

        $this->actingAs($kepalaGudang)->get(route('master.bahan.index'))->assertOk();
        $this->actingAs($kepalaGudang)->get(route('master.supplier.index'))->assertOk();
        $this->actingAs($kepalaGudang)->get(route('gudang.persediaan.index'))->assertOk();
        $this->actingAs($kepalaGudang)->get(route('gudang.persediaan.kartu-stok', $itemPers))->assertOk();
        $this->actingAs($kepalaGudang)->get(route('gudang.opname.index'))->assertOk();
        $this->actingAs($kepalaGudang)->get(route('gudang.pembatalan.index'))->assertOk();
        $this->actingAs($kepalaGudang)->get(route('gudang.rekomendasi.index'))->assertOk();
        $this->actingAs($kepalaGudang)->get(route('gudang.pr.index'))->assertOk();
        $this->actingAs($kepalaGudang)->get(route('gudang.pr.show', $pr))->assertOk();
        $this->actingAs($kepalaGudang)->get(route('gudang.po.index'))->assertOk();

        $this->actingAs($petugasGudang)->get(route('gudang.penyerahan-bahan.index'))->assertOk();
        $this->actingAs($petugasGudang)->get(route('gudang.pengembalian-bahan.index'))->assertOk();
        $this->actingAs($petugasGudang)->get(route('gudang.penerimaan-hasil.index'))->assertOk();
        $this->actingAs($petugasGudang)->get(route('gudang.penyiapan.index'))->assertOk();
        $this->actingAs($petugasGudang)->get(route('gudang.penerimaan-supplier.index'))->assertOk();
        $this->actingAs($petugasGudang)->get(route('gudang.klaim.index'))->assertOk();
    }
}
