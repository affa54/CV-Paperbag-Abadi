<?php

namespace Tests\Feature;

use App\Models\HargaDasarCustom;
use App\Models\KategoriCacat;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\SpkProduksi;
use App\Models\TahapProduksi;
use App\Models\User;
use App\Services\HandoverService;
use App\Services\QcService;
use App\Services\ReworkService;
use App\Services\SalesService;
use App\Services\SpkService;
use App\Services\StockService;
use App\Services\WarehouseService;
use Database\Seeders\ExpoScenarioSeeder;
use Database\Seeders\OrderDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class PertElevenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $name): User
    {
        return User::where('email', $name.'@paperbagabadi.test')->firstOrFail();
    }

    public function test_spk_draft_must_be_published_once_and_final_qc_is_mandatory(): void
    {
        $head = $this->user('kepala.produksi');
        $fold = TahapProduksi::where('kode_tahap', 'PELIPATAN')->sole();
        $product = Produk::where('kode_produk', 'PB-KRF-M')->sole();
        $url = route('produksi.spk.restock.store');
        $values = ['produk_id' => $product->id, 'jumlah_target' => 90, 'tanggal_target_selesai' => today()->addWeek()->toDateString(),
            'prioritas' => 'normal', 'aksi' => 'draf', 'tahap_ids' => [$fold->id],
            'rute' => [$fold->id => ['tenaga' => 3, 'tanpa_qc' => 1]]];
        $this->actingAs($head)->post($url, $values)->assertSessionHas('error');
        $values['rute'][$fold->id]['alasan'] = 'Produk tanpa cetak, cek gabungan pada akhir';
        $this->post($url, $values)->assertSessionHas('status');
        $draft = SpkProduksi::where('status', 'draf')->sole();
        $this->assertNull($draft->diterbitkan_at);
        $stage = $draft->tahapan->first();
        $this->assertFalse($stage->wajib_qc);
        $this->assertSame(3, $stage->jumlah_tenaga_kerja);
        $this->assertTrue($draft->tahapan->last()->wajib_qc);
        $this->get(route('produksi.spk.show', $draft))->assertOk()->assertSee('Periksa rute');
        $this->post(route('produksi.tahap.assign', $stage), ['operator_ids' => [$this->user('operator')->id]])->assertSessionHas('error');
        $publish = route('produksi.spk.publish', $draft);
        $this->actingAs($this->user('operator'))->post($publish)->assertForbidden();
        $this->actingAs($head)->post($publish)->assertSessionHas('status');
        $this->assertNotNull($draft->refresh()->diterbitkan_at);
        $this->post($publish)->assertSessionHas('error');
    }

    public function test_expo_seed_is_repeatable_and_links_four_checkpoints(): void
    {
        $this->seed(OrderDemoSeeder::class);
        $this->seed(ExpoScenarioSeeder::class);
        $count = Penjualan::count();
        $this->seed(ExpoScenarioSeeder::class);
        $this->assertSame($count, Penjualan::count());
        $order = Penjualan::where('catatan', 'DEMO P11 · Tas Butik')->sole();
        $this->assertSame(1412500.0, $order->verifiedTotal());
        $spk = $order->detailPenjualan->sole()->permintaanProduksi->sole()->spkProduksi;
        $this->assertSame(4, $spk->tahapan->count());
        $this->assertSame(500, $spk->tahapan->first()->sisaPekerjaan());
        $this->assertSame(0, $spk->tahapan->last()->sisaPekerjaan());
        $this->actingAs($this->user('kepala.produksi'))->get('/gudang/rekomendasi')->assertOk()->assertSee('Paperbag Hitam Doff');
        $operator = $this->user('operator');
        $inspector = $this->user('qc');
        $clerk = $this->user('petugas.gudang');
        $admin = $this->user('penjualan');
        $qc = app(QcService::class);
        $warehouse = app(WarehouseService::class);
        $progress = ['waktu_mulai' => now()->subHour()->toDateTimeString(), 'qty_dikerjakan' => 500, 'qty_selesai' => 500];
        $this->actingAs($operator)->post(route('produksi.operator.progres', $spk->tahapan->last()), $progress)->assertSessionHas('error');
        foreach ($spk->tahapan as $stage) {
            $this->post(route('produksi.operator.progres', $stage), $progress)->assertSessionHas('status');
            $batch = $qc->submitForQc($stage, 500, 'DEMO', $operator);
            $this->post(route('qc.inspect.store', $batch), ['qty_diperiksa' => 500, 'qty_lolos' => 500, 'qty_gagal' => 0])->assertForbidden();
            if ($stage->urutan === 1) {
                $failure = $qc->recordInspection($batch, [
                    'qty_diperiksa' => 500, 'qty_lolos' => 490, 'qty_gagal' => 10, 'kategori_cacat_id' => KategoriCacat::firstOrFail()->id,
                    'catatan' => 'Warna', 'dugaan_penyebab' => 'Tinta', 'tindakan_disarankan' => 'rework', 'instruksi_perbaikan' => 'Cetak ulang',
                ], null, $inspector);
                $retry = app(ReworkService::class)->recordAndSubmitReQc($failure->rework()->sole(), ['qty_diperbaiki' => 10, 'tindakan_perbaikan' => 'Cetak ulang'], $operator);
                $qc->recordInspection($retry, ['qty_diperiksa' => 10, 'qty_lolos' => 10, 'qty_gagal' => 0], null, $inspector);
            } else {
                $qc->recordInspection($batch, ['qty_diperiksa' => 500, 'qty_lolos' => 500, 'qty_gagal' => 0], null, $inspector);
            }
            $this->assertSame(500, $stage->refresh()->qty_lolos_qc);
        }
        $this->assertSame(500, $spk->refresh()->jumlah_selesai_baik);
        $handover = app(HandoverService::class);
        foreach ([480, 20] as $qty) {
            $offer = $handover->submitHandover($spk, null, $operator);
            $warehouse->confirmProductionHandover($offer, [[
                'detail_serah_terima_id' => $offer->detailSerahTerima->sole()->id, 'qty_diterima' => $qty,
            ]], 'Pengecekan bertahap', $clerk);
            $this->assertSame($qty === 20, $order->penyiapanBarang()->exists());
        }
        $pick = $order->penyiapanBarang()->sole();
        $warehouse->updatePickingPacking($pick, $pick->detailPenyiapan->map(fn ($line) => [
            'detail_penyiapan_id' => $line->id, 'qty_diambil' => $line->qty_diperlukan, 'qty_dikemas' => $line->qty_diperlukan,
        ])->all(), null, $clerk);
        $delivery = ['tanggal_keluar' => today()->toDateString(), 'pihak_penerima_gudang' => 'Kurir DEMO'];
        $this->actingAs($clerk)->post(route('gudang.penyiapan.dispatch', $pick), $delivery)->assertSessionHas('error');
        $sales = app(SalesService::class);
        $paid = $sales->recordPayment($order, ['tanggal_bayar' => today(), 'jenis_pembayaran' => 'pelunasan', 'metode_pembayaran' => 'tunai', 'nominal' => 1412500], null, $admin);
        $sales->verifyPayment($paid, 'tervalidasi', 'DEMO', $this->user('asisten'));
        $warehouse->confirmDispatch($pick, $delivery, $clerk);
        $sales->confirmCustomerReceipt($order->pengiriman()->sole(), ['tanggal_diterima' => now(), 'nama_penerima' => 'Batik Puspa'], UploadedFile::fake()->image('terima.jpg'), $admin);
        $this->assertSame('selesai', $order->refresh()->status->value);
        $this->assertSame(2825000.0, $order->verifiedTotal());
        $this->actingAs($admin)->get(route('penjualan.nota', $order))->assertOk();
        $report = $this->get(route('laporan.penjualan', ['jenis' => 'custom']))->assertOk();
        $this->assertSame(2825000.0, (float) $report->viewData('total'));

        $production = $this->actingAs($this->user('kepala.produksi'))->get(route('laporan.produksi', ['jenis_spk' => 'custom']))->assertOk();
        $this->assertSame(500, $production->viewData('ringkasan')['hasil_akhir_baik']);
        $this->assertCount(4, $production->viewData('qcTahap'));
        $this->assertEquals(2010, $production->viewData('qcTahap')->sum('diperiksa'));
        $this->assertEquals(10, $production->viewData('qcTahap')->sum('gagal'));
    }

    public function test_ready_policy_frozen_destination_and_paid_release_only_once(): void
    {
        $this->seed(OrderDemoSeeder::class);
        $admin = $this->user('penjualan');
        $clerk = $this->user('petugas.gudang');
        $customer = Pelanggan::firstOrFail();
        $product = Produk::where('kode_produk', 'PB-BLU-L')->sole();
        $stock = app(StockService::class);
        $service = app(SalesService::class);
        $form = [
            'aksi' => 'draf', 'form_id' => (string) Str::uuid(), 'tanggal_transaksi' => today()->toDateString(),
            'pelanggan_id' => $customer->id, 'sumber_pelayanan' => 'whatsapp', 'metode_penyerahan' => 'dikirim',
            'jadwal_pengiriman' => today()->addDays(3)->toDateString(), 'alamat_pengiriman' => 'Jalan Demo 77', 'simpan_alamat' => false,
            'items' => [['produk_id' => $product->id, 'jumlah_pcs' => 100]],
        ];
        $url = route('penjualan.ready-stock.store');
        $this->actingAs($admin)->post($url, $form)->assertSessionHas('status');
        $this->post($url, $form)->assertSessionHasErrors('form_id');
        $sale = Penjualan::latest('id')->firstOrFail();
        $this->assertNull($sale->alamat_pelanggan_id);
        $this->assertSame(350, $stock->availableForProduk($product->id));
        $this->assertFalse($customer->alamat()->where('alamat_lengkap', 'Jalan Demo 77')->exists());
        config(['payments.ready_stock' => null]);
        $this->actingAs($admin)->post(route('penjualan.sahkan', $sale))->assertSessionHas('error');
        $this->assertFalse($sale->alokasiStok()->exists());
        config(['payments.ready_stock' => 0]);
        $service->sahkanReadyStock($sale, $admin);
        config(['payments.ready_stock' => null]);
        $before = $customer->nama;
        $customer->update(['nama' => 'Nama berubah']);
        $this->get(route('penjualan.show', $sale))->assertOk()->assertSee('Jalan Demo 77')->assertSee($before);
        $schedule = route('penjualan.jadwal', $sale);
        $dates = ['tanggal_disepakati' => today()->addDays(4)->toDateString()];
        $this->actingAs($clerk)->post($schedule, $dates)->assertForbidden();
        $this->actingAs($admin)->post($schedule, $dates)->assertSessionHas('status');
        $this->post($schedule, $dates)->assertSessionHas('error');
        $this->assertSame($form['jadwal_pengiriman'], $sale->refresh()->tanggal_diminta->toDateString());
        $this->assertSame($dates['tanggal_disepakati'], $sale->tanggal_disepakati->toDateString());
        $this->assertSame(0, $sale->refresh()->dp_persen);
        $balance = $sale->alokasiStok()->sole()->persediaan;
        $this->assertSame(350.0, (float) $balance->stok_fisik);
        $this->assertSame(100.0, (float) $balance->stok_teralokasi);
        $this->assertSame(250, $stock->availableForProduk($product->id));
        $pick = $sale->penyiapanBarang()->sole();
        app(WarehouseService::class)->updatePickingPacking($pick, [['detail_penyiapan_id' => $pick->detailPenyiapan->sole()->id, 'qty_diambil' => 100, 'qty_dikemas' => 100]], null, $clerk);
        $this->actingAs($clerk)->get('/gudang/penyiapan')->assertOk()->assertSee('Jalan Demo 77');
        $url = route('gudang.penyiapan.dispatch', $pick);
        $data = ['tanggal_keluar' => today()->toDateString(), 'pihak_penerima_gudang' => 'Kurir DEMO'];
        $payment = ['jenis_pembayaran' => 'pelunasan', 'metode_pembayaran' => 'tunai', 'tanggal_bayar' => today()];
        $payments = route('penjualan.pembayaran.store', $sale);
        $partial = ['nominal' => 100, 'tanggal_bayar' => today()->toDateString()] + $payment;
        $this->actingAs($admin)->post($payments, $partial)->assertSessionHas('error');
        $partial['saldo_sebelum'] = $sale->total_harga;
        $this->post($payments, ['tanggal_bayar' => today()->addDay()->toDateString()] + $partial)->assertSessionHasErrors('tanggal_bayar');
        $this->post($payments, $partial)->assertSessionHas('status');
        $this->post($payments, $partial)->assertSessionHas('error');
        $pending = $sale->pembayaran()->sole();
        $this->assertSame('menunggu_verifikasi', $pending->status_verifikasi);
        $service->verifyPayment($pending, 'ditolak', 'Bukti salah', $this->user('asisten'));
        $this->assertSame(0.0, $sale->refresh()->verifiedTotal());
        $this->actingAs($clerk)->post($url, $data)->assertSessionHas('error');
        foreach ([['ditolak', 100], ['tervalidasi', $sale->total_harga - 1], ['tervalidasi', 1]] as [$decision,$amount]) {
            $receipt = $service->recordPayment($sale, ['nominal' => $amount] + $payment, null, $admin);
            $this->post($url, $data)->assertSessionHas('error');
            $this->assertSame(350.0, (float) $balance->refresh()->stok_fisik);
            $service->verifyPayment($receipt, $decision, 'DEMO', $this->user('asisten'));
        }
        $this->post($url, $data)->assertSessionHas('status');
        $this->post($url, $data)->assertSessionHas('error');
        $this->assertSame(250.0, (float) $balance->refresh()->stok_fisik);
        $this->assertSame(0.0, (float) $balance->stok_teralokasi);
        $this->assertSame(250, $stock->availableForProduk($product->id));
        $this->actingAs($admin)->post(route('penjualan.pembatalan.store', $sale), ['alasan' => 'Sudah dikirim'])->assertSessionHas('error');
        $this->assertFalse($sale->pembatalan()->exists());
        $received = route('penjualan.pengiriman.terima', $sale->pengiriman()->sole());
        $params = ['tanggal_diterima' => now()->toDateTimeString(), 'nama_penerima' => 'Pelanggan DEMO'];
        $this->actingAs($admin)->post($received, $params)->assertSessionHasErrors('bukti_file');
        $this->post($received, $params + ['bukti_file' => UploadedFile::fake()->image('terima.jpg')])->assertSessionHas('status');
        $this->assertSame('selesai', $sale->refresh()->status->value);
    }

    public function test_custom_tariff_offer_validation_and_postapproval_change(): void
    {
        $admin = $this->user('penjualan');
        $sales = app(SalesService::class);
        $sale = Penjualan::where('jenis_penjualan', 'custom')->sole();
        $detail = $sale->detailPenjualan->sole();
        $old = $detail->revisiAktif;
        $this->assertSame(2825000.0, (float) $sale->total_harga);
        $url = route('penjualan.revisi', $sale);
        $data = ['jumlah_pcs' => 500, 'target_selesai' => today()->addWeek()->toDateString(), 'opsi_ids' => $old->detailBiayaCustom->pluck('opsi_custom_id')->all()];
        $this->actingAs($admin)->post($url, $data + ['harga_kesepakatan_total' => 100000])->assertSessionHasErrors('harga_kesepakatan_total');
        $offer = $sale->penawaranHarga->sole();
        $pdf = route('penjualan.penawaran', [$sale, $offer]);
        $this->get($pdf)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->user('operator'))->get($pdf)->assertForbidden();
        $this->actingAs($admin);
        $approve = function ($revision) use ($admin, $sales, $sale): void {
            $design = $sales->uploadDesain($revision, UploadedFile::fake()->image('logo.png'), null, $admin);
            $price = $sale->penawaranHarga()->where('revisi_custom_id', $revision->id)->latest('id')->firstOrFail();
            $sales->recordCustomerApproval($sale, [
                'penawaran_harga_id' => $price->id, 'desain_custom_id' => $design->id, 'kanal_persetujuan' => 'dokumen',
                'disetujui_pada' => now(), 'bukti_harga' => UploadedFile::fake()->image('harga.png'),
            ], UploadedFile::fake()->image('desain.png'), $admin);
        };
        $approve($old);
        $proof = $offer->refresh()->bukti_harga_path;
        $approve($old);
        $this->assertNotNull($proof);
        $this->assertSame($proof, $offer->refresh()->bukti_harga_path);
        $dp = $sales->recordPayment($sale, ['nominal' => 1412500, 'jenis_pembayaran' => 'dp', 'metode_pembayaran' => 'tunai', 'tanggal_bayar' => today()], null, $admin);
        $this->post(route('penjualan.sahkan', $sale))->assertSessionHas('error');
        $sales->verifyPayment($dp, 'tervalidasi', null, $this->user('asisten'));
        HargaDasarCustom::query()->update(['is_active' => false]);
        $this->post(route('penjualan.sahkan', $sale))->assertSessionHas('error');
        HargaDasarCustom::query()->update(['is_active' => true]);
        $sales->sahkanCustom($sale, $admin);
        $this->get(route('penjualan.show', $sale))->assertOk()->assertSee('Menunggu validasi Produksi');
        $this->post($url, $data)->assertSessionHasErrors('bukti_perubahan');
        $head = $this->user('kepala.produksi');
        foreach (['ditolak', 'disetujui'] as $decision) {
            $this->actingAs($admin)->post($url, $data + ['catatan_khusus' => 'Ubah warna', 'warna' => 'Hijau', 'bukti_perubahan' => UploadedFile::fake()->image('ubah.png')])->assertSessionHas('status');
            $proposal = $detail->revisiCustom()->latest('versi')->firstOrFail();
            $approve($proposal);
            $this->assertTrue($detail->revisiAktif()->sole()->is($old));
            $request = $proposal->permintaanProduksi()->sole();
            $this->actingAs($head)->get(route('produksi.permintaan.index'))->assertOk()->assertSee('Ubah warna');
            app(SpkService::class)->validatePermintaanCustom($request, $decision, 'Tinjauan warna', $head);
            $this->assertTrue($detail->revisiAktif()->sole()->is($decision === 'ditolak' ? $old : $proposal));
        }
        $this->assertSame(4, $sale->penawaranHarga()->count());
    }
}
