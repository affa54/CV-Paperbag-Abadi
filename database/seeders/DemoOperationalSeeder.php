<?php

namespace Database\Seeders;

use App\Models\AlamatPelanggan;
use App\Models\BahanBaku;
use App\Models\HargaDasarCustom;
use App\Models\HargaProduk;
use App\Models\KategoriCacat;
use App\Models\LokasiPenyimpanan;
use App\Models\Mesin;
use App\Models\OpsiCustom;
use App\Models\Pelanggan;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\TahapProduksi;
use App\Models\TarifCustom;
use App\Models\User;
use App\Services\BomService;
use App\Services\ProcurementService;
use App\Services\QcService;
use App\Services\SalesService;
use App\Services\SpkService;
use App\Services\StockService;
use App\Services\WarehouseService;
use Illuminate\Database\Seeder;

class DemoOperationalSeeder extends Seeder
{
    public function run(
        StockService $stockService,
        SalesService $salesService,
        SpkService $spkService,
        BomService $bomService,
        QcService $qcService,
        WarehouseService $warehouseService,
        ProcurementService $procurementService,
    ): void {
        if (! app()->environment('local', 'testing')
            || config('payments.ready_stock') === null
            || config('payments.custom') === null) {
            return;
        }

        if (Produk::query()->exists()) {
            return;
        }

        $pimpinan = User::query()->where('email', 'pimpinan@paperbagabadi.test')->firstOrFail();
        $asisten = User::query()->where('email', 'asisten@paperbagabadi.test')->firstOrFail();
        $adminPenjualan = User::query()->where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
        $kepalaProduksi = User::query()->where('email', 'kepala.produksi@paperbagabadi.test')->firstOrFail();
        $operator = User::query()->where('email', 'operator@paperbagabadi.test')->firstOrFail();
        $stafQc = User::query()->where('email', 'qc@paperbagabadi.test')->firstOrFail();
        $kepalaGudang = User::query()->where('email', 'kepala.gudang@paperbagabadi.test')->firstOrFail();
        $petugasGudang = User::query()->where('email', 'petugas.gudang@paperbagabadi.test')->firstOrFail();

        $pcs = Satuan::query()->where('kode', 'PCS')->firstOrFail();
        $lbr = Satuan::query()->where('kode', 'LBR')->firstOrFail();
        $roll = Satuan::query()->where('kode', 'ROLL')->firstOrFail();
        $kg = Satuan::query()->where('kode', 'KG')->firstOrFail();

        $rakBb1 = LokasiPenyimpanan::query()->where('kode_lokasi', 'RAK-BB-01')->firstOrFail();
        $rakBb2 = LokasiPenyimpanan::query()->where('kode_lokasi', 'RAK-BB-02')->firstOrFail();
        $rakBj1 = LokasiPenyimpanan::query()->where('kode_lokasi', 'RAK-BJ-01')->firstOrFail();

        // 1. Master Pelanggan
        $pelanggan1 = Pelanggan::create([
            'kode_pelanggan' => 'PLG-202612-0001',
            'nama' => 'Boutique Melati Yogyakarta',
            'tipe_pelanggan' => 'perusahaan',
            'no_telepon' => '08122778801',
            'whatsapp' => '08122778801',
            'email' => 'order@boutiquemelati.id',
            'is_active' => true,
            'created_by' => $adminPenjualan->id,
        ]);
        AlamatPelanggan::create([
            'pelanggan_id' => $pelanggan1->id,
            'label_alamat' => 'Toko Malioboro',
            'nama_penerima' => 'Ibu Melati',
            'no_telepon' => '08122778801',
            'alamat_lengkap' => 'Jl. Malioboro No. 112, Yogyakarta',
            'kota' => 'Yogyakarta',
            'kode_pos' => '55271',
            'is_default' => true,
        ]);

        $pelanggan2 = Pelanggan::create([
            'kode_pelanggan' => 'PLG-202612-0002',
            'nama' => 'Kopi Nusantara Roastery',
            'tipe_pelanggan' => 'perusahaan',
            'no_telepon' => '08139220012',
            'whatsapp' => '08139220012',
            'is_active' => true,
            'created_by' => $adminPenjualan->id,
        ]);
        AlamatPelanggan::create([
            'pelanggan_id' => $pelanggan2->id,
            'label_alamat' => 'Kafe Jakal',
            'nama_penerima' => 'Budi Santosa',
            'no_telepon' => '08139220012',
            'alamat_lengkap' => 'Jl. Kaliurang KM 6.5, Sleman',
            'kota' => 'Sleman',
            'is_default' => true,
        ]);

        $pelanggan3 = Pelanggan::create([
            'kode_pelanggan' => 'PLG-202612-0003',
            'nama' => 'Toko Kue Kartika',
            'tipe_pelanggan' => 'perusahaan',
            'no_telepon' => '08564321009',
            'whatsapp' => '08564321009',
            'is_active' => true,
            'created_by' => $adminPenjualan->id,
        ]);
        AlamatPelanggan::create([
            'pelanggan_id' => $pelanggan3->id,
            'label_alamat' => 'Outlet Utama',
            'nama_penerima' => 'Ibu Kartika',
            'no_telepon' => '08564321009',
            'alamat_lengkap' => 'Jl. Gejayan No. 45, Depok, Sleman',
            'kota' => 'Sleman',
            'is_default' => true,
        ]);

        // 2. Master Produk & Harga
        $produk1 = Produk::create([
            'kode_produk' => 'PB-KRF-M',
            'nama' => 'Paperbag Kraft Polos Sedang',
            'jenis_produk' => 'ready_stock',
            'satuan_id' => $pcs->id,
            'ukuran_teks' => '25 x 10 x 30 cm',
            'panjang_cm' => 25, 'lebar_cm' => 10, 'tinggi_cm' => 30,
            'bahan_utama' => 'Kraft Coklat',
            'gramatur' => '150 gsm',
            'jenis_tali_default' => 'Tali Kraft Twist',
            'stok_minimum' => 300,
            'is_active' => true,
            'created_by' => $asisten->id,
        ]);

        $produk2 = Produk::create([
            'kode_produk' => 'PB-KRF-L',
            'nama' => 'Paperbag Kraft Polos Besar',
            'jenis_produk' => 'ready_stock',
            'satuan_id' => $pcs->id,
            'ukuran_teks' => '32 x 12 x 40 cm',
            'panjang_cm' => 32, 'lebar_cm' => 12, 'tinggi_cm' => 40,
            'bahan_utama' => 'Kraft Coklat',
            'gramatur' => '150 gsm',
            'jenis_tali_default' => 'Tali Kraft Twist',
            'stok_minimum' => 200,
            'is_active' => true,
            'created_by' => $asisten->id,
        ]);

        $produk3 = Produk::create([
            'kode_produk' => 'PB-ART-M',
            'nama' => 'Paperbag Art Carton Putih Polos',
            'jenis_produk' => 'ready_stock',
            'satuan_id' => $pcs->id,
            'ukuran_teks' => '24 x 9 x 28 cm',
            'panjang_cm' => 24, 'lebar_cm' => 9, 'tinggi_cm' => 28,
            'bahan_utama' => 'Art Carton',
            'gramatur' => '230 gsm',
            'jenis_tali_default' => 'Tali Kur Putih',
            'finishing_default' => 'Laminasi Doff',
            'stok_minimum' => 200,
            'is_active' => true,
            'created_by' => $asisten->id,
        ]);

        HargaProduk::create(['produk_id' => $produk1->id, 'min_qty' => 1, 'harga_satuan' => 2500, 'berlaku_mulai' => now()->subDays(10)->toDateString(), 'is_active' => true, 'ditetapkan_oleh' => $pimpinan->id]);
        HargaProduk::create(['produk_id' => $produk2->id, 'min_qty' => 1, 'harga_satuan' => 3200, 'berlaku_mulai' => now()->subDays(10)->toDateString(), 'is_active' => true, 'ditetapkan_oleh' => $pimpinan->id]);
        HargaProduk::create(['produk_id' => $produk3->id, 'min_qty' => 1, 'harga_satuan' => 4500, 'berlaku_mulai' => now()->subDays(10)->toDateString(), 'is_active' => true, 'ditetapkan_oleh' => $pimpinan->id]);

        // 3. Master Bahan Baku, Supplier, Mesin
        $bbKraft = BahanBaku::create(['kode_bahan' => 'BB-KRF-150', 'nama' => 'Kertas Kraft Coklat 150gsm (Plano)', 'kategori' => 'kertas', 'satuan_id' => $lbr->id, 'lokasi_default_id' => $rakBb1->id, 'stok_minimum' => 300, 'lead_time_hari' => 3]);
        $bbArt = BahanBaku::create(['kode_bahan' => 'BB-ART-230', 'nama' => 'Kertas Art Carton 230gsm (Plano)', 'kategori' => 'kertas', 'satuan_id' => $lbr->id, 'lokasi_default_id' => $rakBb1->id, 'stok_minimum' => 250, 'lead_time_hari' => 4]);
        $bbTali = BahanBaku::create(['kode_bahan' => 'BB-TALI-KUR', 'nama' => 'Tali Kur Hitam 4mm', 'kategori' => 'tali', 'satuan_id' => $roll->id, 'lokasi_default_id' => $rakBb2->id, 'stok_minimum' => 120, 'lead_time_hari' => 2]);
        $bbLem = BahanBaku::create(['kode_bahan' => 'BB-LEM-PVAC', 'nama' => 'Lem PVAc Putih Kemasan', 'kategori' => 'lem', 'satuan_id' => $kg->id, 'lokasi_default_id' => $rakBb2->id, 'stok_minimum' => 15, 'lead_time_hari' => 2]);

        $sup1 = Supplier::create(['kode_supplier' => 'SUP-001', 'nama' => 'PT Kertas Mandiri Jaya', 'alamat' => 'Jl. Industri Raya No. 88, Semarang', 'kota' => 'Semarang', 'kontak_person' => 'Pak Darmawan', 'no_telepon' => '0247654321']);
        $sup2 = Supplier::create(['kode_supplier' => 'SUP-002', 'nama' => 'CV Tali & Aksesoris Nusantara', 'alamat' => 'Jl. Solo KM 9, Sleman', 'kota' => 'Sleman', 'kontak_person' => 'Bu Ratna', 'no_telepon' => '0274551234']);
        $sup1->bahanBaku()->sync([$bbKraft->id => ['is_utama' => true, 'harga_estimasi' => 4200, 'lead_time_hari' => 3], $bbArt->id => ['is_utama' => true, 'harga_estimasi' => 6500, 'lead_time_hari' => 4]]);
        $sup2->bahanBaku()->sync([$bbTali->id => ['is_utama' => true, 'harga_estimasi' => 28000, 'lead_time_hari' => 2], $bbLem->id => ['is_utama' => true, 'harga_estimasi' => 35000, 'lead_time_hari' => 2]]);

        Mesin::create(['kode_mesin' => 'MSN-CTK-01', 'nama' => 'Mesin Cetak Offset Heidelberg', 'jenis' => 'Offset', 'kapasitas_per_jam' => 500, 'status' => 'aktif']);
        Mesin::create(['kode_mesin' => 'MSN-LPT-01', 'nama' => 'Mesin Pon & Lipat Otomatis', 'jenis' => 'Finishing', 'kapasitas_per_jam' => 600, 'status' => 'aktif']);

        // 4. Harga Dasar & Opsi Tarif Custom
        HargaDasarCustom::create(['kode_aturan' => 'HDC-STD', 'nama_aturan' => 'Harga Dasar Paperbag Custom Standar', 'min_qty' => 1, 'harga_dasar_per_pcs' => 3800, 'berlaku_mulai' => now()->subDays(10)->toDateString(), 'is_active' => true, 'ditetapkan_oleh' => $pimpinan->id]);

        $opsiCetak = OpsiCustom::create(['kategori' => 'cetakan', 'kode_opsi' => 'CTK-2W', 'nama_opsi' => 'Cetak Offset 2 Warna']);
        $opsiTali = OpsiCustom::create(['kategori' => 'tali', 'kode_opsi' => 'TLI-KUR', 'nama_opsi' => 'Tali Kur Premium + Mata Ayam']);
        $opsiFinish = OpsiCustom::create(['kategori' => 'finishing', 'kode_opsi' => 'FNS-DOFF', 'nama_opsi' => 'Laminasi Doff']);
        $opsiDesain = OpsiCustom::create(['kategori' => 'desain', 'kode_opsi' => 'DSN-JASA', 'nama_opsi' => 'Jasa Desain & Setup Plat']);

        TarifCustom::create(['opsi_custom_id' => $opsiCetak->id, 'tipe_tarif' => 'per_pcs', 'min_qty' => 1, 'nominal' => 600, 'berlaku_mulai' => now()->subDays(10)->toDateString(), 'is_active' => true, 'ditetapkan_oleh' => $pimpinan->id]);
        TarifCustom::create(['opsi_custom_id' => $opsiTali->id, 'tipe_tarif' => 'per_pcs', 'min_qty' => 1, 'nominal' => 450, 'berlaku_mulai' => now()->subDays(10)->toDateString(), 'is_active' => true, 'ditetapkan_oleh' => $pimpinan->id]);
        TarifCustom::create(['opsi_custom_id' => $opsiFinish->id, 'tipe_tarif' => 'per_pcs', 'min_qty' => 1, 'nominal' => 500, 'berlaku_mulai' => now()->subDays(10)->toDateString(), 'is_active' => true, 'ditetapkan_oleh' => $pimpinan->id]);
        TarifCustom::create(['opsi_custom_id' => $opsiDesain->id, 'tipe_tarif' => 'biaya_tetap', 'min_qty' => 1, 'nominal' => 150000, 'berlaku_mulai' => now()->subDays(10)->toDateString(), 'is_active' => true, 'ditetapkan_oleh' => $pimpinan->id]);

        // 5. Saldo Awal Persediaan Gudang (termasuk stok tali di bawah minimum)
        $stockService->receiveGoodStock($stockService->ensureItemForBahan($bbKraft), $rakBb1->id, 1200, 'App\Models\BahanBaku', $bbKraft->id, 'SALDO-AWAL-01', $kepalaGudang, 'Saldo awal bahan baku');
        $stockService->receiveGoodStock($stockService->ensureItemForBahan($bbArt), $rakBb1->id, 800, 'App\Models\BahanBaku', $bbArt->id, 'SALDO-AWAL-02', $kepalaGudang, 'Saldo awal bahan baku');
        $stockService->receiveGoodStock($stockService->ensureItemForBahan($bbTali), $rakBb2->id, 80, 'App\Models\BahanBaku', $bbTali->id, 'SALDO-AWAL-03', $kepalaGudang, 'Saldo awal tali kur (di bawah minimum)');
        $stockService->receiveGoodStock($stockService->ensureItemForBahan($bbLem), $rakBb2->id, 45, 'App\Models\BahanBaku', $bbLem->id, 'SALDO-AWAL-04', $kepalaGudang, 'Saldo awal lem');

        $stockService->receiveGoodStock($stockService->ensureItemForProduk($produk1), $rakBj1->id, 1500, 'App\Models\Produk', $produk1->id, 'SALDO-BJ-01', $kepalaGudang, 'Saldo awal Ready Stock');
        $stockService->receiveGoodStock($stockService->ensureItemForProduk($produk2), $rakBj1->id, 650, 'App\Models\Produk', $produk2->id, 'SALDO-BJ-02', $kepalaGudang, 'Saldo awal Ready Stock');
        $stockService->receiveGoodStock($stockService->ensureItemForProduk($produk3), $rakBj1->id, 600, 'App\Models\Produk', $produk3->id, 'SALDO-BJ-03', $kepalaGudang, 'Saldo awal Ready Stock');

        // 6. Skenario 1: Ready Stock Disahkan (Menunggu Picking Gudang + DP Menunggu Verifikasi)
        $pjl1 = $salesService->createReadyStock([
            'pelanggan_id' => $pelanggan1->id,
            'alamat_pelanggan_id' => $pelanggan1->alamat()->first()?->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'dikirim',
            'tanggal_transaksi' => now()->toDateString(),
            'items' => [['produk_id' => $produk1->id, 'jumlah_pcs' => 200]],
        ], true, $adminPenjualan);

        $salesService->recordPayment($pjl1, [
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 250000,
            'metode_pembayaran' => 'transfer',
            'jenis_pembayaran' => 'dp',
        ], null, $adminPenjualan);

        // 7. Skenario 2: Ready Stock Selesai Sampai Diterima Pelanggan
        $pjl2 = $salesService->createReadyStock([
            'pelanggan_id' => $pelanggan2->id,
            'alamat_pelanggan_id' => $pelanggan2->alamat()->first()?->id,
            'sumber_pelayanan' => 'datang_langsung',
            'metode_penyerahan' => 'ambil_sendiri',
            'tanggal_transaksi' => now()->subDays(2)->toDateString(),
            'items' => [['produk_id' => $produk3->id, 'jumlah_pcs' => 150]],
        ], true, $adminPenjualan);

        $bayar2 = $salesService->recordPayment($pjl2, [
            'tanggal_bayar' => now()->subDays(2)->toDateString(),
            'nominal' => 675000,
            'metode_pembayaran' => 'tunai',
            'jenis_pembayaran' => 'pelunasan',
        ], null, $adminPenjualan);
        $salesService->verifyPayment($bayar2, 'tervalidasi', 'Pembayaran tunai terkonfirmasi', $asisten);

        $penyiapan2 = $pjl2->penyiapanBarang()->with('detailPenyiapan')->firstOrFail();
        $warehouseService->updatePickingPacking($penyiapan2, $penyiapan2->detailPenyiapan->map(fn ($d) => [
            'detail_penyiapan_id' => $d->id,
            'qty_diambil' => $d->qty_diperlukan,
            'qty_dikemas' => $d->qty_diperlukan,
        ])->all(), 'Dikemas 3 ikat rapi', $petugasGudang);

        $warehouseService->confirmDispatch($penyiapan2, [
            'tanggal_keluar' => now()->subDay()->toDateString(),
            'pihak_penerima_gudang' => 'Budi Santosa',
        ], $petugasGudang);

        $salesService->confirmCustomerReceipt($pjl2->pengiriman()->firstOrFail(), [
            'tanggal_diterima' => now()->subDay(),
            'nama_penerima' => 'Budi Santosa',
        ], ExpoScenarioSeeder::proof('Penerimaan pelanggan'), $adminPenjualan);

        // 8. Skenario 3: Custom Order -> Validasi -> SPK -> BOM -> Permintaan Bahan -> Progres -> Pengajuan QC
        $salesService->createCustomOrder([
            'pelanggan_id' => $pelanggan3->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'dikirim',
            'jenis_produk' => 'Paperbag Kue Kartika Laminasi Doff',
            'panjang_cm' => 26,
            'lebar_cm' => 14,
            'tinggi_cm' => 28,
            'bahan_baku_id' => $bbArt->id,
            'spesifikasi_bahan' => 'Art Carton 230 gsm',
            'warna' => 'Putih Cream',
            'cetakan' => 'Offset 2 Warna Logo Kartika',
            'tali' => 'Tali Kur Hitam',
            'finishing' => 'Laminasi Doff + Mata Ayam',
            'jumlah_pcs' => 500,
            'target_selesai' => now()->addDays(6)->toDateString(),
            'opsi_ids' => [$opsiCetak->id, $opsiTali->id, $opsiFinish->id, $opsiDesain->id],
        ], null, $adminPenjualan);

        // Skenario produksi terpisah. Pesanan Custom menunggu desain dan bukti asli.
        $allTahapIds = TahapProduksi::query()->orderBy('urutan_default')->pluck('id')->all();
        $spkBatch = $spkService->issueSpkRestock($produk3, [
            'jumlah_target' => 500,
            'prioritas' => 'tinggi',
            'tanggal_target_selesai' => now()->addDays(5)->toDateString(),
            'instruksi_kerja' => 'Periksa mutu cetakan pada batch pertama.',
        ], $allTahapIds, $kepalaProduksi);

        $bomBatch = $bomService->saveBom($spkBatch, [
            ['bahan_baku_id' => $bbArt->id, 'kebutuhan_per_unit' => 0.5, 'toleransi_persen' => 5],
            ['bahan_baku_id' => $bbTali->id, 'kebutuhan_per_unit' => 0.02, 'toleransi_persen' => 0],
        ], 'BOM versi 1 untuk restock', $kepalaProduksi);

        $reqBahan = $bomService->createMaterialRequest($spkBatch, $bomBatch->detailBom->map(fn ($d) => [
            'bahan_baku_id' => $d->bahan_baku_id,
            'detail_bom_id' => $d->id,
            'qty_diminta' => $d->kebutuhan_total,
        ])->all(), now()->toDateString(), 'Kebutuhan batch pertama', $kepalaProduksi);

        $warehouseService->issueMaterials($reqBahan, $reqBahan->detailPermintaan->map(fn ($d) => [
            'detail_permintaan_bahan_id' => $d->id,
            'qty_diserahkan' => round((float) $d->qty_diminta * 0.5, 2),
        ])->all(), $operator->name, 'Penyerahan tahap 1', $petugasGudang);

        $preparation = $spkBatch->tahapan->first();
        $spkService->assignOperators($preparation, [$operator->id], 'Persiapan batch awal', $kepalaProduksi);
        $preparation->progresProduksi()->create(['operator_id' => $operator->id, 'waktu_mulai' => now()->subHours(2), 'waktu_selesai' => now()->subHour(), 'qty_dikerjakan' => 250, 'qty_selesai' => 250]);
        $tahapCetak = $spkBatch->tahapan->firstWhere('titik_qc_kode', 'qc_hasil_cetak');
        if ($tahapCetak) {
            $spkService->assignOperators($tahapCetak, [$operator->id], 'Cetak 500 lembar awal', $kepalaProduksi);
            $tahapCetak->progresProduksi()->create(['operator_id' => $operator->id, 'waktu_mulai' => now()->subHour(), 'waktu_selesai' => now(), 'qty_dikerjakan' => 250, 'qty_selesai' => 250]);
            $qcService->submitForQc($tahapCetak, 250, 'Batch 1 hasil cetak siap diperiksa', $operator);
        }

        // 9. Skenario 4: SPK RESTOCK + QC Gagal + Rework + Pra-Packing Lolos
        $spkRestock = $spkService->issueSpkRestock($produk2, [
            'jumlah_target' => 300,
            'prioritas' => 'normal',
            'tanggal_target_selesai' => now()->addDays(4)->toDateString(),
            'instruksi_kerja' => 'Restock gudang ukuran besar',
        ], TahapProduksi::query()->where('kode_tahap', 'PRA_PACKING')->pluck('id')->all(), $kepalaProduksi);

        ExpoScenarioSeeder::supply($spkRestock, $kepalaProduksi, $operator, $petugasGudang);
        $tahapPraPacking = $spkRestock->tahapan->firstWhere('titik_qc_kode', 'qc_pra_packing');
        if ($tahapPraPacking) {
            $spkService->assignOperators($tahapPraPacking, [$operator->id], 'Proses pra-packing', $kepalaProduksi);
            $tahapPraPacking->progresProduksi()->create(['operator_id' => $operator->id, 'waktu_mulai' => now()->subHour(), 'waktu_selesai' => now(), 'qty_dikerjakan' => 300, 'qty_selesai' => 300]);
            $qcr = $qcService->submitForQc($tahapPraPacking, 300, 'Batch lengkap siap QC Pra-Packing', $operator);
            $qcService->recordInspection($qcr, [
                'qty_diperiksa' => 300,
                'qty_lolos' => 280,
                'qty_gagal' => 20,
                'kategori_cacat_id' => KategoriCacat::firstOrFail()->id,
                'catatan' => 'Periksa sambungan lem',
                'tindakan_disarankan' => 'rework',
                'dugaan_penyebab' => 'Lem ujung kurang rapat',
                'instruksi_perbaikan' => 'Lem ulang 20 pcs dan ajukan QC ulang',
            ], null, $stafQc);
        }

        // 10. Skenario 5: Pengadaan Bahan (1 PR menunggu approval, 1 PR disetujui -> terbit PO terbuka)
        $procurementService->createPr([
            'tanggal_dibutuhkan' => now()->addDays(2)->toDateString(),
            'alasan' => 'Stok Tali Kur Hitam di bawah batas minimum (80 dari 120 roll)',
        ], [
            ['bahan_baku_id' => $bbTali->id, 'qty_diminta' => 100],
        ], true, $kepalaGudang);

        $pr2 = $procurementService->createPr([
            'tanggal_dibutuhkan' => now()->addDays(5)->toDateString(),
            'alasan' => 'Penambahan stok Kertas Kraft 150gsm',
        ], [
            ['bahan_baku_id' => $bbKraft->id, 'qty_diminta' => 500],
        ], true, $kepalaGudang);

        $approvedPr2 = $procurementService->decidePr($pr2, [
            $pr2->detailPr->first()->id => 500,
        ], 'disetujui', 'Disetujui sesuai kebutuhan produksi', $asisten);

        $procurementService->createPo($approvedPr2, [
            'supplier_id' => $sup1->id,
            'eta' => now()->addDays(3)->toDateString(),
        ], [
            [
                'detail_pr_id' => $approvedPr2->detailPr->first()->id,
                'qty_dipesan' => 500,
                'harga_satuan' => 4200,
            ],
        ], $kepalaGudang);
    }
}
