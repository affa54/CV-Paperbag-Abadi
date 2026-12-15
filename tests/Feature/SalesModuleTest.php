<?php

namespace Tests\Feature;

use App\Enums\StatusPenjualan;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Persediaan;
use App\Models\Produk;
use App\Models\User;
use App\Services\PricingService;
use App\Services\SalesService;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SalesModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_role_access_boundaries_on_sales_and_pricing_endpoints(): void
    {
        $pimpinan = User::query()->where('email', 'pimpinan@paperbagabadi.test')->firstOrFail();
        $qc = User::query()->where('email', 'qc@paperbagabadi.test')->firstOrFail();
        $penjualan = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();

        // Staf QC dan Admin Penjualan tidak dapat mengubah harga produk
        $produk = Produk::query()->firstOrFail();
        $this->actingAs($qc)->post(route('penjualan.harga.produk.store'), [
            'produk_id' => $produk->id,
            'min_qty' => 1,
            'harga_satuan' => 9999,
            'berlaku_mulai' => now()->toDateString(),
        ])->assertForbidden();

        $this->actingAs($penjualan)->post(route('penjualan.harga.produk.store'), [
            'produk_id' => $produk->id,
            'min_qty' => 1,
            'harga_satuan' => 9999,
            'berlaku_mulai' => now()->toDateString(),
        ])->assertForbidden();

        // Pimpinan hanya baca, tidak bisa membuat transaksi penjualan
        $pelanggan = Pelanggan::query()->firstOrFail();
        $this->actingAs($pimpinan)->post(route('penjualan.ready-stock.store'), [
            'pelanggan_id' => $pelanggan->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'dikirim',
            'tanggal_transaksi' => now()->toDateString(),
            'aksi' => 'draf',
            'items' => [['produk_id' => $produk->id, 'jumlah_pcs' => 10]],
        ])->assertForbidden();
    }

    public function test_draft_does_not_change_stock_and_approval_allocates_without_reducing_physical(): void
    {
        $admin = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $pelanggan = Pelanggan::query()->firstOrFail();
        $produk = Produk::query()->where('kode_produk', 'PB-KRF-M')->firstOrFail();

        $stockService = app(StockService::class);
        $salesService = app(SalesService::class);

        $persediaanAwal = Persediaan::query()
            ->whereHas('itemPersediaan', fn ($q) => $q->where('produk_id', $produk->id))
            ->firstOrFail();

        $fisikAwal = (float) $persediaanAwal->stok_fisik;
        $tersediaAwal = $stockService->availableForProduk($produk->id);

        // Simpan sebagai draf -> stok fisik dan tersedia tetap sama
        $draft = $salesService->createReadyStock([
            'pelanggan_id' => $pelanggan->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'dikirim',
            'items' => [['produk_id' => $produk->id, 'jumlah_pcs' => 100]],
        ], false, $admin);

        $this->assertSame(StatusPenjualan::DRAF, $draft->status);
        $this->assertSame($tersediaAwal, $stockService->availableForProduk($produk->id));
        $this->assertSame($fisikAwal, (float) $persediaanAwal->fresh()->stok_fisik);

        // Pengesahan -> mengalokasikan stok, stok fisik belum berkurang
        $salesService->sahkanReadyStock($draft, $admin);
        $this->assertSame($tersediaAwal - 100, $stockService->availableForProduk($produk->id));
        $this->assertSame($fisikAwal, (float) $persediaanAwal->fresh()->stok_fisik);
    }

    public function test_overselling_beyond_available_stock_is_rejected(): void
    {
        $admin = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $pelanggan = Pelanggan::query()->firstOrFail();
        $produk = Produk::query()->where('kode_produk', 'PB-KRF-M')->firstOrFail();
        $stockService = app(StockService::class);
        $salesService = app(SalesService::class);

        $tersedia = $stockService->availableForProduk($produk->id);

        $this->expectException(RuntimeException::class);
        $salesService->createReadyStock([
            'pelanggan_id' => $pelanggan->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'dikirim',
            'items' => [['produk_id' => $produk->id, 'jumlah_pcs' => $tersedia + 50]],
        ], true, $admin);
    }

    public function test_price_change_does_not_mutate_existing_approved_transactions(): void
    {
        $pimpinan = User::query()->where('email', 'pimpinan@paperbagabadi.test')->firstOrFail();
        $produk = Produk::query()->where('kode_produk', 'PB-KRF-M')->firstOrFail();
        $existingTrx = Penjualan::query()->where('jenis_penjualan', 'ready_stock')->firstOrFail();
        $oldTotal = (float) $existingTrx->total_harga;

        app(PricingService::class)->record('harga_produk', [
            'produk_id' => $produk->id,
            'min_qty' => 1,
            'harga_satuan' => 9900,
            'berlaku_mulai' => now()->toDateString(),
        ], $pimpinan);
        $this->assertSame(9900.0, (float) app(PricingService::class)->resolveReadyStockPrice($produk->id, 1)->harga_satuan);

        $this->assertSame($oldTotal, (float) $existingTrx->fresh()->total_harga);
    }

    public function test_custom_order_cannot_be_approved_without_design_and_customer_approval(): void
    {
        $admin = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $pelanggan = Pelanggan::query()->firstOrFail();
        $salesService = app(SalesService::class);

        $custom = $salesService->createCustomOrder([
            'pelanggan_id' => $pelanggan->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'dikirim',
            'jenis_produk' => 'Paperbag Custom Test',
            'panjang_cm' => 20,
            'lebar_cm' => 10,
            'tinggi_cm' => 25,
            'spesifikasi_bahan' => 'Kraft 150 gsm',
            'jumlah_pcs' => 100,
        ], null, $admin);

        $this->expectException(RuntimeException::class);
        $salesService->sahkanCustom($custom, $admin);
    }

    public function test_admin_can_upload_custom_design_and_record_customer_approval_via_http(): void
    {
        Storage::fake('local');

        $admin = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $pelanggan = Pelanggan::query()->firstOrFail();

        $custom = app(SalesService::class)->createCustomOrder([
            'pelanggan_id' => $pelanggan->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'dikirim',
            'jenis_produk' => 'Paperbag Upload Desain Test',
            'panjang_cm' => 20,
            'lebar_cm' => 10,
            'tinggi_cm' => 25,
            'spesifikasi_bahan' => 'Kraft 150 gsm',
            'jumlah_pcs' => 100,
        ], null, $admin);

        $revisi = $custom->detailPenjualan()->firstOrFail()->revisiAktif()->firstOrFail();

        $this->actingAs($admin)->post(route('penjualan.custom.desain.store', $revisi), [
            'desain_file' => UploadedFile::fake()->image('desain-baru.png'),
            'catatan_desain' => 'Logo depan',
        ])->assertRedirect();

        $this->assertDatabaseHas('desain_custom', [
            'revisi_custom_id' => $revisi->id,
            'versi_desain' => 1,
            'nama_file_asli' => 'desain-baru.png',
        ]);

        $this->actingAs($admin)->post(route('penjualan.persetujuan.store', $custom), [
            'desain_custom_id' => $revisi->desainCustom->first()->id,
            'penawaran_harga_id' => $custom->penawaranHarga->first()->id,
            'bukti_file' => UploadedFile::fake()->image('bukti.jpg'),
            'bukti_harga' => UploadedFile::fake()->image('harga.jpg'),
            'kanal_persetujuan' => 'whatsapp',
            'disetujui_pada' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect()->assertSessionHas('status');
    }

    public function test_cancellation_releases_allocation_and_dispatched_order_cannot_be_cancelled(): void
    {
        $admin = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $kepalaGudang = User::query()->where('email', 'kepala.gudang@paperbagabadi.test')->firstOrFail();
        $pelanggan = Pelanggan::query()->firstOrFail();
        $produk = Produk::query()->where('kode_produk', 'PB-KRF-M')->firstOrFail();

        $stockService = app(StockService::class);
        $salesService = app(SalesService::class);

        $awal = $stockService->availableForProduk($produk->id);
        $trx = $salesService->createReadyStock([
            'pelanggan_id' => $pelanggan->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'dikirim',
            'items' => [['produk_id' => $produk->id, 'jumlah_pcs' => 50]],
        ], true, $admin);

        $this->assertSame($awal - 50, $stockService->availableForProduk($produk->id));

        $pembatalan = $salesService->requestCancellation($trx, 'Pelanggan batal sebelum kirim', $admin);
        $this->actingAs($kepalaGudang)->get(route('gudang.pembatalan.index'))->assertOk()->assertSee('Alokasi aktif 50 pcs')->assertSee('Belum keluar');
        $decision = route('gudang.pembatalan.confirm', $pembatalan);
        $this->post($decision, ['approve' => 1, 'catatan_konfirmasi' => 'Barang belum keluar'])->assertSessionHas('status');
        $this->post($decision, ['approve' => 1])->assertSessionHas('error');
        $this->assertSame($kepalaGudang->id, $pembatalan->refresh()->dikonfirmasi_oleh);
        $this->actingAs($admin)->get(route('penjualan.show', $trx))->assertOk()->assertSee('Barang belum keluar')
            ->assertSee($kepalaGudang->name)->assertSee($pembatalan->dikonfirmasi_at->format('d/m/Y H:i'));
        $draft = $salesService->createReadyStock([
            'pelanggan_id' => $pelanggan->id, 'sumber_pelayanan' => 'whatsapp', 'metode_penyerahan' => 'ambil_sendiri',
            'items' => [['produk_id' => $produk->id, 'jumlah_pcs' => 10]],
        ], false, $admin);
        $this->post(route('penjualan.pembatalan.store', $draft), ['alasan' => 'Pesanan berubah'])->assertSessionHas('status');
        $this->assertSame(StatusPenjualan::DIBATALKAN, $draft->refresh()->status);
        $this->assertFalse($draft->alokasiStok()->exists());

        $this->assertSame(StatusPenjualan::DIBATALKAN, $trx->fresh()->status);
        $this->assertSame($awal, $stockService->availableForProduk($produk->id));
    }
}
