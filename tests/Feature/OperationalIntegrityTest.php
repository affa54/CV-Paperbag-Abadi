<?php

namespace Tests\Feature;

use App\Enums\StatusPengadaan;
use App\Models\BahanBaku;
use App\Models\DetailPenyerahanBahan;
use App\Models\KategoriCacat;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Persediaan;
use App\Models\Produk;
use App\Models\PurchaseOrder;
use App\Models\TahapProduksi;
use App\Models\User;
use App\Models\UsulanHarga;
use App\Services\HandoverService;
use App\Services\PricingService;
use App\Services\ProcurementService;
use App\Services\QcService;
use App\Services\ReworkService;
use App\Services\SalesService;
use App\Services\SpkService;
use App\Services\StockService;
use App\Services\WarehouseService;
use Database\Seeders\ExpoScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalIntegrityTest extends TestCase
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

    public function test_price_authority_and_effective_date(): void
    {
        $assistant = $this->user('asisten');
        $boss = $this->user('pimpinan');
        $product = Produk::firstOrFail();
        $pricing = app(PricingService::class);
        $old = $pricing->resolveReadyStockPrice($product->id, 10);
        $this->actingAs($assistant)->post(route('penjualan.harga.produk.store'), [
            'produk_id' => $product->id, 'min_qty' => 10, 'max_qty' => 20, 'harga_satuan' => 6725, 'berlaku_mulai' => today()->addDay()->toDateString(),
        ])->assertSessionHas('status');
        $proposal = UsulanHarga::sole();
        $this->assertSame('menunggu', $proposal->status);
        $decision = route('penjualan.harga.decide', $proposal);
        $this->post($decision, ['keputusan' => 'setuju'])->assertForbidden();
        $this->assertSame($old->id, $pricing->resolveReadyStockPrice($product->id, 10, today()->addDay())->id);
        $this->actingAs($boss)->get(route('master.users.index'))->assertForbidden();
        $this->get(route('penjualan.harga.index'))->assertOk()->assertSee('6.725');
        $this->post($decision, ['keputusan' => 'setuju'])->assertSessionHas('status');
        $this->post($decision, ['keputusan' => 'setuju'])->assertSessionHasErrors('harga');
        $this->assertSame($assistant->id, $proposal->refresh()->dicatat_oleh);
        $this->assertSame($boss->id, $proposal->diputuskan_oleh);
        $this->assertSame($old->id, $pricing->resolveReadyStockPrice($product->id, 10)->id);
        $this->assertSame($old->id, $pricing->resolveReadyStockPrice($product->id, 21, today()->addDay())->id);
        $this->assertSame($boss->id, $pricing->resolveReadyStockPrice($product->id, 10, today()->addDay())->ditetapkan_oleh);
    }

    public function test_nota_and_payments_respect_roles_and_verification(): void
    {
        Storage::fake('local');
        $admin = $this->user('penjualan');
        $sale = app(SalesService::class)->createReadyStock([
            'pelanggan_id' => Pelanggan::firstOrFail()->id, 'sumber_pelayanan' => 'whatsapp', 'metode_penyerahan' => 'dikirim',
            'items' => [['produk_id' => Produk::firstOrFail()->id, 'jumlah_pcs' => 10]],
        ], false, $admin);
        $url = route('penjualan.nota', $sale);
        $this->actingAs($admin)->get($url)->assertStatus(409);
        app(SalesService::class)->sahkanReadyStock($sale, $admin);
        $data = ['nominal' => $sale->total_harga, 'jenis_pembayaran' => 'pelunasan', 'metode_pembayaran' => 'transfer', 'tanggal_bayar' => today()->toDateString()];
        $this->post(route('penjualan.pembayaran.store', $sale), $data + ['bukti_file' => UploadedFile::fake()->image('transfer.jpg')])->assertSessionHas('status');
        $payment = $sale->pembayaran()->sole();
        $this->post(route('penjualan.pembayaran.store', $sale), $data)->assertSessionHas('error');
        $this->assertSame(0.0, $sale->fresh()->verifiedTotal());
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $file = route('berkas', ['pembayaran', $payment->id]);
        $this->get($file)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->user('qc'))->get($url)->assertForbidden();
        $this->get($file)->assertForbidden();
        $verify = route('penjualan.pembayaran.verify', $payment);
        $this->actingAs($this->user('pimpinan'))->post($verify, ['status_verifikasi' => 'tervalidasi'])->assertForbidden();
        $assistant = $this->user('asisten');
        $this->actingAs($assistant)->get($file)->assertOk();
        $this->get(route('penjualan.show', $sale))->assertOk()->assertSee($payment->nomor_pembayaran)->assertSee('Sisa tagihan');
        $this->post($verify, ['status_verifikasi' => 'tervalidasi', 'catatan' => 'Mutasi cocok'])->assertSessionHas('status');
        $this->assertSame($assistant->id, $payment->refresh()->diverifikasi_oleh);
        $this->get(route('penjualan.show', $sale))->assertOk()->assertSee('Mutasi cocok')->assertSee($assistant->name)
            ->assertSee($payment->diverifikasi_at->format('d/m/Y H:i'));
        $this->assertSame((float) $sale->total_harga, $sale->fresh()->verifiedTotal());
        $this->assertStringStartsWith('%PDF-', $this->get($url)->assertOk()->getContent());
        $this->post($verify, ['status_verifikasi' => 'ditolak'])->assertSessionHas('error');
    }

    public function test_missing_evidence_stale_design_and_private_files(): void
    {
        Storage::fake('local');
        $admin = $this->user('penjualan');
        $order = Penjualan::where('jenis_penjualan', 'custom')->sole();
        $revision = $order->detailPenjualan->first()->revisiAktif;
        $sales = app(SalesService::class);
        $first = $sales->uploadDesain($revision, UploadedFile::fake()->image('v1.png'), null, $admin);
        $params = ['kanal_persetujuan' => 'dokumen', 'disetujui_pada' => now()->toDateTimeString(), 'desain_custom_id' => $first->id, 'penawaran_harga_id' => $order->penawaranHarga->first()->id];
        $url = route('penjualan.persetujuan.store', $order);
        $this->actingAs($admin)->post($url, $params)->assertSessionHasErrors('bukti_file');
        $this->get(route('penjualan.show', $order))->assertOk()->assertSee('v1.png');
        $params['bukti_file'] = UploadedFile::fake()->image('ttd.png');
        $params['bukti_harga'] = UploadedFile::fake()->image('harga.png');
        $this->post($url, $params)->assertSessionHas('status');
        $sales->uploadDesain($revision, UploadedFile::fake()->image('v2.png'), null, $admin);
        $this->post($url, $params)->assertSessionHas('error');
        $this->post(route('penjualan.sahkan', $order))->assertSessionHas('error');
        $this->assertCount(2, $revision->desainCustom()->get());
        $this->assertSame(1, $order->persetujuanPelanggan()->count());
        $this->actingAs($this->user('qc'))->get(route('berkas', ['desain', $first->id]))->assertForbidden();
        $this->assertDatabaseMissing('permintaan_produksi', ['revisi_custom_id' => $revision->id]);
    }

    public function test_partial_qc_queue_rework_and_no_duplicate_output(): void
    {
        $head = $this->user('kepala.produksi');
        $operator = $this->user('operator');
        $staff = $this->user('qc');
        $spk = app(SpkService::class)->issueSpkRestock(Produk::firstOrFail(), [
            'prioritas' => 'normal', 'jumlah_target' => 850, 'tanggal_target_selesai' => today()->addDays(5),
        ], [TahapProduksi::where('kode_tahap', 'PRA_PACKING')->firstOrFail()->id], $head);
        $stage = $spk->tahapan->first();
        $this->actingAs($operator)->get(route('produksi.spk.show', $spk))->assertForbidden();
        app(SpkService::class)->assignOperators($stage, [$operator->id], null, $head);
        $this->post(route('produksi.operator.progres', $stage), [
            'waktu_mulai' => now()->subHour()->toDateTimeString(), 'qty_dikerjakan' => 850, 'qty_selesai' => 850,
        ])->assertSessionHas('error');
        ExpoScenarioSeeder::supply($spk, $head, $operator, $this->user('petugas.gudang'));
        $this->post(route('produksi.operator.progres', $stage), [
            'waktu_mulai' => now()->subHour()->toDateTimeString(), 'qty_dikerjakan' => 850, 'qty_selesai' => 850,
        ])->assertSessionHas('status');
        $qc = app(QcService::class);
        $submission = $qc->submitForQc($stage, 850, null, $operator);
        $this->assertSame($operator->id, $submission->diajukan_oleh);
        $this->assertNotNull($submission->waktu_pengajuan);
        $this->assertSame('menunggu_qc', $submission->status->value);
        $this->post(route('produksi.operator.ajukan-qc', $stage), ['qty_diajukan' => 1])->assertSessionHas('error');
        $url = route('qc.inspect.store', $submission);
        $first = ['sisa_sebelum' => 850, 'qty_diperiksa' => 500, 'qty_lolos' => 475, 'qty_gagal' => 25, 'catatan' => 'Cek cetakan', 'instruksi_perbaikan' => 'Perbaiki cetak'];
        $this->actingAs($staff)->post($url, $first)->assertSessionHas('error');
        $cats = KategoriCacat::where('is_active', true)->take(2)->get();
        $first['cacat'] = $cats->map(fn ($cat, $i) => ['kategori_cacat_id' => $cat->id, 'qty_cacat' => $i ? 10 : 15, 'dugaan_penyebab' => 'Proses', 'tindakan_disarankan' => 'rework'])->all();
        $this->post($url, $first)->assertSessionHas('status');
        $this->travel(1)->days();
        $this->get(route('qc.index', ['spk' => $spk->nomor_spk, 'status' => 'sedang_diperiksa']))->assertOk()->assertSee('350 pcs');
        $this->get(route('qc.show', $submission))->assertOk()->assertSee($cats->first()->nama);
        $this->travelBack();
        $this->post($url, ['sisa_sebelum' => 350, 'qty_diperiksa' => 351, 'qty_lolos' => 351, 'qty_gagal' => 0])->assertSessionHas('error');
        $this->post($url, ['sisa_sebelum' => 350, 'qty_diperiksa' => 350, 'qty_lolos' => 350, 'qty_gagal' => 0])->assertSessionHas('status');
        $this->assertCount(2, $submission->pemeriksaanQc);
        $this->assertSame(825, $spk->refresh()->jumlah_selesai_baik);
        $failed = $submission->pemeriksaanQc->firstWhere('qty_gagal', 25);
        $this->assertSame($staff->id, $failed->staf_qc_id);
        $this->assertNotNull($failed->waktu_mulai);
        $this->assertSame(25, $failed->detailCacat->sum('qty_cacat'));
        $repeat = app(ReworkService::class)->recordAndSubmitReQc($failed->rework()->sole(), ['qty_diperbaiki' => 25, 'tindakan_perbaikan' => 'Cetak ulang'], $operator);
        $this->post(route('qc.inspect.store', $repeat), ['sisa_sebelum' => 25, 'qty_diperiksa' => 26, 'qty_lolos' => 26, 'qty_gagal' => 0])->assertSessionHas('error');
        $qc->recordInspection($repeat, ['qty_diperiksa' => 25, 'qty_lolos' => 25, 'qty_gagal' => 0], null, $staff);
        $this->assertSame(850, $spk->refresh()->jumlah_selesai_baik);
        $this->assertSame(850, $spk->hasilProduksi->sum('qty_hasil_baik'));
        $stock = app(StockService::class);
        $before = $stock->availableForProduk($spk->produk_id);
        $handover = app(HandoverService::class)->submitHandover($spk, null, $operator);
        $this->assertSame($before, $stock->availableForProduk($spk->produk_id));
        app(WarehouseService::class)->confirmProductionHandover($handover, $handover->detailSerahTerima->map(fn ($row) => [
            'detail_serah_terima_id' => $row->id, 'qty_diterima' => $row->qty_diajukan,
        ])->all(), null, $this->user('petugas.gudang'));
        $this->assertSame($before + 850, $stock->availableForProduk($spk->produk_id));
    }

    public function test_competing_drafts_and_incomplete_packing_do_not_double_spend_stock(): void
    {
        $admin = $this->user('penjualan');
        $product = Produk::where('kode_produk', 'PB-KRF-M')->firstOrFail();
        $stock = app(StockService::class);
        $qty = (int) $stock->availableForProduk($product->id);
        $data = ['pelanggan_id' => Pelanggan::firstOrFail()->id, 'sumber_pelayanan' => 'whatsapp', 'metode_penyerahan' => 'dikirim',
            'items' => [['produk_id' => $product->id, 'jumlah_pcs' => $qty]]];
        $sales = app(SalesService::class);
        $first = $sales->createReadyStock($data, false, $admin);
        $second = $sales->createReadyStock($data, false, $admin);
        $sales->sahkanReadyStock($first, $admin);
        $this->actingAs($admin)->post(route('penjualan.sahkan', $second))->assertSessionHas('error');
        $this->assertSame(0, $stock->availableForProduk($product->id));
        $this->assertFalse($second->alokasiStok()->exists());
        $pick = $first->penyiapanBarang()->sole();
        $lines = $pick->detailPenyiapan->map(fn ($d) => [
            'detail_penyiapan_id' => $d->id, 'qty_diambil' => $d->qty_diperlukan, 'qty_dikemas' => $d->qty_diperlukan - 1,
            'checklist_picking' => 1, 'checklist_packing' => 1,
        ])->all();
        $this->actingAs($this->user('petugas.gudang'))->post(route('gudang.penyiapan.picking-packing', $pick), ['items' => $lines])->assertSessionHas('status');
        $this->assertSame('packing', $pick->refresh()->status);
        $this->post(route('gudang.penyiapan.dispatch', $pick), ['tanggal_keluar' => today()->toDateString(), 'pihak_penerima_gudang' => 'Kurir'])->assertSessionHas('error');
        $this->assertFalse($first->pengeluaranBarang()->exists());
        $delivery = $first->pengiriman()->sole();
        $this->assertNull($delivery->pengeluaran_barang_id);
        $this->assertSame('menunggu_pengeluaran', $delivery->status);
    }

    public function test_pr_submission_and_stale_opname_are_protected(): void
    {
        $head = $this->user('kepala.gudang');
        $pr = app(ProcurementService::class)->createPr(['tanggal_dibutuhkan' => today()->addDays(4)], [
            ['bahan_baku_id' => BahanBaku::firstOrFail()->id, 'qty_diminta' => 50],
        ], false, $head);
        $url = route('gudang.pr.submit', $pr);
        $this->actingAs($this->user('petugas.gudang'))->post($url)->assertForbidden();
        $this->actingAs($head)->post($url)->assertSessionHas('status');
        $this->post($url)->assertSessionHas('error');
        $this->assertSame(StatusPengadaan::MENUNGGU_PERSETUJUAN, $pr->refresh()->status);

        $balance = Persediaan::where('stok_fisik', '>', 50)->firstOrFail();
        $start = (float) $balance->stok_fisik;
        $opname = app(WarehouseService::class)->createStockOpname([
            ['persediaan_id' => $balance->id, 'stok_fisik' => $start + 3, 'alasan' => 'Hasil hitung fisik'],
        ], null, today()->toDateString(), null, true, $head);
        $balance->increment('stok_fisik');
        $this->actingAs($this->user('asisten'))->post(route('gudang.opname.approve', $opname), ['decision' => 'disetujui'])
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Saldo telah berubah'));
        $this->assertSame($start + 1, (float) $balance->refresh()->stok_fisik);
    }

    public function test_partial_inspection_preserves_receipt_and_limits_claims_to_actual_returns(): void
    {
        Storage::fake('local');
        $clerk = $this->user('petugas.gudang');
        $po = PurchaseOrder::firstOrFail();
        $line = $po->detailPo()->firstOrFail();
        $url = route('gudang.penerimaan-supplier.store', $po);
        $today = ['tanggal_terima' => today()->toDateString()];
        $item = ['detail_po_id' => $line->id];
        $this->actingAs($clerk)->post($url, $today + ['items' => [$item + [
            'qty_datang' => 100, 'qty_diperiksa' => 60, 'qty_lolos' => 50, 'qty_gagal' => 10, 'catatan_qc' => 'Terkena air',
            'bukti_file' => UploadedFile::fake()->image('klaim.jpg'),
        ]]])->assertSessionHas('status');
        $receipt = $po->penerimaanSupplier()->sole();
        $this->assertSame('menunggu_qc', $receipt->status);
        $this->post($url, $today + ['lanjutan_id' => $receipt->detailPenerimaan()->sole()->id, 'items' => [$item + [
            'qty_datang' => 40, 'qty_diperiksa' => 40, 'qty_lolos' => 40, 'qty_gagal' => 0,
        ]]])->assertSessionHas('status');
        $this->assertSame('selesai_qc', $receipt->refresh()->status);
        $this->assertSame(90.0, (float) $line->refresh()->qty_diterima_lolos);
        $claim = $po->klaimSupplier()->sole();
        $this->get(route('berkas', ['klaim', $claim->id]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $returnUrl = route('gudang.klaim.retur', $claim);
        $this->post($returnUrl, ['qty_retur' => 6])->assertSessionHas('status');
        $this->post($returnUrl, ['qty_retur' => 5])->assertSessionHas('error');
        $this->post($url, $today + ['klaim_supplier_id' => $claim->id, 'items' => [$item + [
            'qty_datang' => 7, 'qty_diperiksa' => 7, 'qty_lolos' => 7, 'qty_gagal' => 0,
        ]]])->assertSessionHas('error');
        $this->assertSame(1, $po->penerimaanSupplier()->count());
        $this->assertSame(6.0, $claim->sisaPenggantian());
        $this->assertSame(4.0, $claim->sisaRetur());
        $this->actingAs($this->user('penjualan'))->get(route('berkas', ['klaim', $claim->id]))->assertForbidden();
    }

    public function test_material_returns_consume_the_original_issue_once(): void
    {
        $line = DetailPenyerahanBahan::where('qty_diserahkan', '>', 2)->firstOrFail();
        $spk = $line->penyerahanBahan->permintaanBahan->spkProduksi;
        $url = route('produksi.spk.pengembalian-bahan', $spk);
        $row = ['detail_penyerahan_bahan_id' => $line->id];
        $this->actingAs($this->user('operator'))->post($url, ['items' => [$row + ['qty_diajukan' => 2]]])->assertSessionHas('status');
        $this->post($url, ['items' => [$row + ['qty_diajukan' => $line->qty_diserahkan]]])->assertSessionHas('error');
        $return = $spk->pengembalianBahan()->sole();
        $this->actingAs($this->user('petugas.gudang'))->get(route('gudang.pengembalian-bahan.index'))
            ->assertOk()->assertSee($line->penyerahanBahan->nomor_penyerahan);
        $confirm = route('gudang.pengembalian-bahan.confirm', $return);
        $data = ['items' => [['detail_pengembalian_bahan_id' => $return->detailPengembalian()->sole()->id, 'qty_layak' => 1, 'qty_rusak' => 1]]];
        $stock = app(StockService::class);
        $material = $line->persediaan->itemPersediaan->bahan_baku_id;
        $before = $stock->availableForBahan($material);
        $this->post($confirm, $data)->assertSessionHas('status');
        $this->post($confirm, $data)->assertSessionHas('error');
        $this->assertSame($before + 1, $stock->availableForBahan($material));
        $this->assertDatabaseHas('persediaan', ['item_persediaan_id' => $line->persediaan->item_persediaan_id,
            'lokasi_penyimpanan_id' => $stock->defaultQuarantineLocationId(), 'stok_karantina' => 1]);
    }

    public function test_returned_design_requires_another_revision_and_retains_approval_history(): void
    {
        Storage::fake('local');
        $sales = app(SalesService::class);
        $admin = $this->user('penjualan');
        $order = Penjualan::where('jenis_penjualan', 'custom')->sole();
        $detail = $order->detailPenjualan->first();
        $revision = $detail->revisiAktif;
        $design = $sales->uploadDesain($revision, UploadedFile::fake()->image('contoh.png'), null, $admin);
        $approval = $sales->recordCustomerApproval($order, [
            'desain_custom_id' => $design->id, 'penawaran_harga_id' => $order->penawaranHarga->first()->id,
            'bukti_harga' => UploadedFile::fake()->image('harga.png'),
            'kanal_persetujuan' => 'whatsapp', 'disetujui_pada' => now(),
        ], UploadedFile::fake()->image('bukti.png'), $admin);
        $dp = $sales->recordPayment($order, ['nominal' => $order->total_harga / 2, 'jenis_pembayaran' => 'dp', 'metode_pembayaran' => 'tunai', 'tanggal_bayar' => today()], null, $admin);
        $sales->verifyPayment($dp, 'tervalidasi', null, $this->user('asisten'));
        $sales->sahkanCustom($order, $admin);
        $request = $detail->permintaanProduksi()->sole();
        app(SpkService::class)->validatePermintaanCustom($request, 'dikembalikan', 'Sesuaikan tinggi', $this->user('kepala.produksi'));
        $this->actingAs($admin)->get(route('penjualan.show', $order))->assertOk()->assertSee('Sesuaikan tinggi');
        $this->post(route('penjualan.sahkan', $order))->assertSessionHas('error');
        $this->post(route('penjualan.revisi', $order), [
            'jumlah_pcs' => 500, 'tinggi_cm' => 42, 'target_selesai' => today()->addWeek()->toDateString(),
        ])->assertSessionHas('status');
        $this->assertFalse($revision->refresh()->is_aktif);
        $this->assertSame(42.0, (float) $detail->refresh()->revisiAktif->tinggi_cm);
        $this->assertSame(2, $order->penawaranHarga()->count());
        $this->assertSame($design->id, $approval->refresh()->desain_custom_id);
        $this->get(route('berkas', ['persetujuan', $approval->id]))->assertOk();
        $this->post(route('penjualan.sahkan', $order))->assertSessionHas('error');
        $this->assertSame(1, $detail->permintaanProduksi()->count());
    }

    public function test_todays_confirmed_sales_are_included_in_both_dashboard_and_single_day_report(): void
    {
        $this->actingAs($this->user('pimpinan'));
        $today = today()->toDateString();
        $dashboard = route('dashboard.pimpinan');
        $report = route('laporan.penjualan', ['dari' => $today, 'sampai' => $today]);
        $monthlyBefore = (float) $this->get($dashboard)->assertOk()->viewData('totalPenjualanBulanIni');
        $dailyBefore = (float) $this->get($report)->assertOk()->viewData('total');

        $sale = app(SalesService::class)->createReadyStock([
            'pelanggan_id' => Pelanggan::firstOrFail()->id,
            'sumber_pelayanan' => 'whatsapp',
            'metode_penyerahan' => 'ambil_sendiri',
            'tanggal_transaksi' => $today,
            'items' => [['produk_id' => Produk::firstOrFail()->id, 'jumlah_pcs' => 10]],
        ], true, $this->user('penjualan'));

        $this->assertGreaterThan(0, $sale->total_harga);
        $this->assertSame($monthlyBefore + $sale->total_harga, (float) $this->get($dashboard)->assertOk()->viewData('totalPenjualanBulanIni'));
        $this->assertSame($dailyBefore + $sale->total_harga, (float) $this->get($report)->assertOk()->viewData('total'));
        $this->get(route('laporan.penjualan', ['dari' => today()->addDay()->toDateString()]))
            ->assertOk()->assertViewHas('rows', fn ($rows) => $rows->isEmpty());
    }

    public function test_dashboard_counts_all_low_materials_and_orders_awaiting_claims(): void
    {
        $head = $this->user('kepala.gudang');
        $url = route('dashboard.gudang');
        $before = $this->actingAs($head)->get($url)->assertOk()->viewData('stats');
        $sample = BahanBaku::where('is_active', true)->firstOrFail();
        foreach (range(1, 11) as $number) {
            $material = $sample->replicate();
            $material->kode_bahan = 'TEST-'.$number;
            $material->nama = 'Bahan uji '.$number;
            $material->stok_minimum = 1;
            $material->save();
        }
        $order = PurchaseOrder::where('status', 'diterbitkan')->firstOrFail();
        $order->update(['status' => StatusPengadaan::MENUNGGU_KLAIM]);
        $after = $this->get($url)->assertOk();
        $this->assertSame($before['bahan_menipis'] + 11, $after->viewData('stats')['bahan_menipis']);
        $this->assertSame($before['po_terbuka'], $after->viewData('stats')['po_terbuka']);
        $this->get($url.'?bahan=2')->assertOk()->assertSee('Bahan uji 11');
        $this->actingAs($this->user('pimpinan'))->get(route('dashboard.pimpinan'))->assertOk()
            ->assertViewHas('poTerbuka', $before['po_terbuka'])
            ->assertViewHas('bahanMenipis', fn ($items) => $items->total() === $before['bahan_menipis'] + 11);
    }
}
