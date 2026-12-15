<?php

namespace Database\Seeders;

use App\Models\BahanBaku;
use App\Models\KategoriCacat;
use App\Models\OpsiCustom;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\SpkProduksi;
use App\Models\TahapProduksi;
use App\Models\User;
use App\Services\BomService;
use App\Services\PricingService;
use App\Services\QcService;
use App\Services\SalesService;
use App\Services\SpkService;
use App\Services\WarehouseService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ExpoScenarioSeeder extends Seeder
{
    public function run(SalesService $sales, SpkService $production, PricingService $pricing, QcService $qc): void
    {
        $path = str_replace('\\', '/', DB::connection()->getDatabaseName());
        if (! app()->environment('testing') && (! app()->environment('local') || DB::connection()->getDriverName() !== 'sqlite'
            || realpath($path) !== realpath(storage_path('framework/testing/iscp-expo.sqlite')))) {
            throw new \RuntimeException('Skenario ini khusus untuk SQLite EXPO.');
        }
        DB::transaction(function () use ($sales, $production, $pricing, $qc): void {
            $customer = Pelanggan::where('kode_pelanggan', 'DEMO-CT-BTK')->lockForUpdate()->sole();
            if (Penjualan::where('pelanggan_id', $customer->id)->where('catatan', 'DEMO P11 · Tas Butik')->exists()) {
                return;
            }
            $role = static fn (string $name): User => User::where('email', $name.'@paperbagabadi.test')->sole();
            $admin = $role('penjualan');
            $assistant = $role('asisten');
            $head = $role('kepala.produksi');
            $clerk = $role('petugas.gudang');
            $operator = $role('operator');
            $boss = $role('pimpinan');
            $inspector = $role('qc');
            foreach (BahanBaku::with('supplier')->get() as $material) {
                if ($material->supplier->count() === 1 && ! $material->supplier->first()->pivot->is_utama) {
                    $material->setPrimarySupplier($material->supplier->first()->id);
                }
            }
            $blue = Produk::where('kode_produk', 'PB-BLU-L')->sole();
            $pricing->record('harga_produk', ['produk_id' => $blue->id, 'min_qty' => 250, 'harga_satuan' => 4900, 'berlaku_mulai' => today()->toDateString()], $boss);
            $pricing->record('harga_dasar_custom', ['kode_aturan' => 'DEMO-P11-1000', 'nama_aturan' => 'DEMO 1.000 tas', 'min_qty' => 1000, 'harga_dasar_per_pcs' => 3600, 'berlaku_mulai' => today()->toDateString()], $boss);
            $pricing->record('harga_produk', ['produk_id' => $blue->id, 'min_qty' => 500, 'harga_satuan' => 4750, 'berlaku_mulai' => today()->addWeek()->toDateString()], $assistant);
            $contact = ['pelanggan_id' => $customer->id, 'sumber_pelayanan' => 'whatsapp', 'metode_penyerahan' => 'dikirim', 'alamat_pelanggan_id' => $customer->alamat()->firstOrFail()->id];
            $sales->createReadyStock($contact + ['items' => [['produk_id' => $blue->id, 'jumlah_pcs' => 100]], 'catatan' => 'DEMO P11 · Biru Laut'], false, $admin);
            $black = Produk::where('kode_produk', 'PB-INK-M')->sole();
            $sales->createReadyStock($contact + ['items' => [['produk_id' => $black->id, 'jumlah_pcs' => 240]], 'catatan' => 'DEMO P11 · Alokasi'], true, $admin);
            $order = $sales->createCustomOrder($contact + [
                'produk_id' => Produk::where('kode_produk', 'CT-BTK')->sole()->id,
                'jenis_produk' => 'Tas Butik', 'panjang_cm' => 28, 'lebar_cm' => 10, 'tinggi_cm' => 35, 'warna' => 'Biru navy',
                'bahan_baku_id' => BahanBaku::where('kode_bahan', 'BB-ART-230')->sole()->id, 'spesifikasi_bahan' => 'Art Carton 230 gsm',
                'cetakan' => 'Offset dua warna', 'tali' => 'Kur premium', 'finishing' => 'Doff',
                'jumlah_pcs' => 500, 'opsi_ids' => OpsiCustom::whereIn('kode_opsi', ['CTK-2W', 'TLI-KUR', 'FNS-DOFF', 'DSN-JASA'])->pluck('id')->all(),
                'target_selesai' => today()->addWeek(), 'catatan_khusus' => 'DEMO P11 · Tas Butik',
            ], self::proof('Acuan Tas Butik v1'), $admin);
            $detail = $order->detailPenjualan->sole();
            $design = $sales->uploadDesain($detail->revisiAktif, self::proof('Acuan Tas Butik v2 - cetak dua warna'), 'DEMO v2', $admin);
            $sales->recordCustomerApproval($order, [
                'desain_custom_id' => $design->id, 'penawaran_harga_id' => $order->penawaranHarga->sole()->id,
                'kanal_persetujuan' => 'dokumen', 'disetujui_pada' => now(), 'bukti_harga' => self::proof('Persetujuan total Rp '.$order->total_harga),
            ], self::proof('Persetujuan desain v2'), $admin);
            $payment = $sales->recordPayment($order, ['tanggal_bayar' => today(), 'nominal' => $order->total_harga / 2, 'jenis_pembayaran' => 'dp', 'metode_pembayaran' => 'transfer'], self::proof('Uang muka Tas Butik'), $admin);
            $sales->verifyPayment($payment, 'tervalidasi', 'DEMO', $assistant);
            $sales->sahkanCustom($order, $admin);
            $request = $production->validatePermintaanCustom($detail->permintaanProduksi()->sole(), 'disetujui', 'DEMO · Acuan v2', $head);
            $custom = $production->issueSpkCustom($request, ['tanggal_target_selesai' => today()->addWeek(), 'instruksi_kerja' => 'DEMO · Tas Butik'], TahapProduksi::whereNotNull('titik_qc_kode')->pluck('id')->all(), $head);
            self::supply($custom, $head, $operator, $clerk, 'BB-ART-230');
            foreach ($custom->tahapan as $stage) {
                $production->assignOperators($stage, [$operator->id], 'Ikuti acuan v2', $head);
            }

            $restock = $production->issueSpkRestock(Produk::where('kode_produk', 'PB-KRF-M')->sole(), ['jumlah_target' => 850, 'instruksi_kerja' => 'DEMO P11 · QC parsial', 'tanggal_target_selesai' => today()->addDays(4)], [], $head);
            self::supply($restock, $head, $operator, $clerk);
            $stage = $restock->tahapan->sole();
            $production->assignOperators($stage, [$operator->id], 'DEMO P11', $head);
            $stage->progresProduksi()->create(['operator_id' => $operator->id, 'waktu_mulai' => now()->subHour(), 'waktu_selesai' => now(), 'qty_dikerjakan' => 850, 'qty_selesai' => 850]);
            $batch = $qc->submitForQc($stage, 850, 'DEMO P11', $operator);
            $qc->recordInspection($batch, [
                'qty_diperiksa' => 500, 'qty_lolos' => 475, 'qty_gagal' => 25, 'kategori_cacat_id' => KategoriCacat::where('is_active', true)->firstOrFail()->id,
                'catatan' => 'DEMO · Sambungan terbuka', 'dugaan_penyebab' => 'Lem kurang merata', 'tindakan_disarankan' => 'rework', 'instruksi_perbaikan' => 'Rekatkan kembali sambungan',
            ], self::proof('Contoh temuan QC pada 25 tas'), $inspector);
        });
    }

    public static function supply(SpkProduksi $spk, User $head, User $operator, User $clerk, string $code = 'BB-KRF-150'): void
    {
        $materials = app(BomService::class);
        $paper = BahanBaku::where('kode_bahan', $code)->sole();
        $bom = $materials->saveBom($spk, [['bahan_baku_id' => $paper->id, 'kebutuhan_per_unit' => 0.5]], 'DEMO', $head);
        $line = $bom->detailBom->sole();
        $request = $materials->createMaterialRequest($spk, [[
            'bahan_baku_id' => $paper->id, 'detail_bom_id' => $line->id, 'qty_diminta' => $line->kebutuhan_total,
        ]], today()->toDateString(), 'DEMO', $head);
        app(WarehouseService::class)->issueMaterials($request, [[
            'detail_permintaan_bahan_id' => $request->detailPermintaan->sole()->id,
            'qty_diserahkan' => $line->kebutuhan_total,
        ]], $operator->name, 'DEMO', $clerk);
    }

    public static function proof(string $description): UploadedFile
    {
        $image = imagecreatetruecolor(760, 210);
        imagefill($image, 0, 0, imagecolorallocate($image, 246, 247, 251));
        $ink = imagecolorallocate($image, 51, 62, 91);
        imagestring($image, 5, 30, 40, 'DEMO  /  CV PAPERBAG ABADI', $ink);
        imagestring($image, 5, 30, 92, $description, $ink);
        imagestring($image, 4, 30, 151, 'Simulasi EXPO. Tidak berlaku untuk transaksi nyata.', $ink);
        ob_start();
        imagepng($image);

        return UploadedFile::fake()->createWithContent('DEMO.png', (string) ob_get_clean());
    }
}
