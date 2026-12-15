<?php

namespace Tests\Feature;

use App\Enums\StatusPengadaan;
use App\Models\BahanBaku;
use App\Models\PermintaanBahan;
use App\Models\Persediaan;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ProcurementService;
use App\Services\StockService;
use App\Services\WarehouseService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class WarehouseAndProcurementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_petugas_gudang_cannot_approve_pr_and_po_cannot_exceed_approved_pr(): void
    {
        $petugas = User::query()->where('email', 'petugas.gudang@paperbagabadi.test')->firstOrFail();
        $asisten = User::query()->where('email', 'asisten@paperbagabadi.test')->firstOrFail();
        $kepalaGudang = User::query()->where('email', 'kepala.gudang@paperbagabadi.test')->firstOrFail();
        $supplier = Supplier::query()->firstOrFail();

        $prMenunggu = PurchaseRequisition::query()
            ->where('status', StatusPengadaan::MENUNGGU_PERSETUJUAN->value)
            ->firstOrFail();

        // Petugas gudang tidak dapat menyetujui PR
        $this->actingAs($petugas)->post(route('gudang.pr.decide', $prMenunggu), [
            'decision' => 'disetujui',
        ])->assertForbidden();

        // Asisten Pimpinan menyetujui sebagian (60 dari 100)
        $detailPr = $prMenunggu->detailPr->firstOrFail();
        $procurementService = app(ProcurementService::class);
        $procurementService->decidePr($prMenunggu, [$detailPr->id => 60], 'disetujui', 'Setujui sebagian', $asisten);

        // PO melebihi jumlah disetujui ditolak
        $this->expectException(RuntimeException::class);
        $procurementService->createPo($prMenunggu->fresh(), [
            'supplier_id' => $supplier->id,
        ], [[
            'detail_pr_id' => $detailPr->id,
            'qty_dipesan' => 80,
            'harga_satuan' => 25000,
        ]], $kepalaGudang);
    }

    public function test_inbound_qc_quarantine_return_and_replacement_flow(): void
    {
        $petugas = User::query()->where('email', 'petugas.gudang@paperbagabadi.test')->firstOrFail();
        $stockService = app(StockService::class);
        $procurementService = app(ProcurementService::class);

        $po = PurchaseOrder::query()->where('status', StatusPengadaan::DITERBITKAN->value)->firstOrFail();
        $detailPo = $po->detailPo->firstOrFail();
        $bahan = $detailPo->bahanBaku;

        $tersediaAwal = $stockService->availableForBahan($bahan->id);

        // Terima bertahap: 150 datang -> 100 lolos, 50 gagal masuk karantina
        $penerimaan1 = $procurementService->receiveFromSupplier($po, [
            'tanggal_terima' => now()->toDateString(),
        ], [[
            'detail_po_id' => $detailPo->id,
            'qty_datang' => 150,
            'qty_diperiksa' => 150,
            'qty_lolos' => 100,
            'qty_gagal' => 50,
            'catatan_qc' => 'Kertas lembab',
        ]], $petugas);

        // Hanya yang lolos menambah stok tersedia; 50 masuk karantina dan tidak tersedia
        $this->assertSame($tersediaAwal + 100, $stockService->availableForBahan($bahan->id));

        $klaim = $po->klaimSupplier()->firstOrFail();
        $this->assertSame(50.0, (float) $klaim->qty_gagal);

        // Retur karantina mengurangi stok karantina
        $procurementService->confirmReturnToSupplier($klaim, 50, 'Dikembalikan ke supplier', $petugas);
        $quarantineLoc = $stockService->defaultQuarantineLocationId();
        $karantinaSaldo = Persediaan::query()
            ->where('lokasi_penyimpanan_id', $quarantineLoc)
            ->whereHas('itemPersediaan', fn ($q) => $q->where('bahan_baku_id', $bahan->id))
            ->value('stok_karantina');
        $this->assertSame(0.0, (float) $karantinaSaldo);

        // Barang pengganti wajib diperiksa ulang via inbound QC
        $procurementService->receiveFromSupplier($po->fresh(), [
            'tanggal_terima' => now()->toDateString(),
            'klaim_supplier_id' => $klaim->id,
        ], [[
            'detail_po_id' => $detailPo->id,
            'qty_datang' => 50,
            'qty_diperiksa' => 50,
            'qty_lolos' => 50,
            'qty_gagal' => 0,
        ]], $petugas);

        $this->assertSame('selesai', $klaim->fresh()->status);
        $this->assertSame($tersediaAwal + 150, $stockService->availableForBahan($bahan->id));
    }

    public function test_partial_pr_and_replacement_fulfil_one_hundred_once(): void
    {
        $head = User::where('email', 'kepala.gudang@paperbagabadi.test')->sole();
        $assistant = User::where('email', 'asisten@paperbagabadi.test')->sole();
        $clerk = User::where('email', 'petugas.gudang@paperbagabadi.test')->sole();
        $supplier = Supplier::where('kode_supplier', 'SUP-001')->sole();
        $paper = BahanBaku::where('kode_bahan', 'BB-KRF-150')->sole();
        $art = BahanBaku::where('kode_bahan', 'BB-ART-230')->sole();
        $service = app(ProcurementService::class);
        $stock = app(StockService::class);
        $initial = $stock->availableForBahan($paper->id);
        $pr = $service->createPr(['tanggal_dibutuhkan' => today()->addDays(2), 'alasan' => 'Uji penerimaan'], [
            ['bahan_baku_id' => $paper->id, 'qty_diminta' => 120],
            ['bahan_baku_id' => $art->id, 'qty_diminta' => 30],
        ], true, $head);
        $line = $pr->detailPr->firstWhere('bahan_baku_id', $paper->id);
        $pr = $service->decidePr($pr, [$line->id => 100, $pr->detailPr->firstWhere('bahan_baku_id', $art->id)->id => 0], 'disetujui', 'Cukup kraft', $assistant);
        $this->assertSame(StatusPengadaan::DISETUJUI_SEBAGIAN, $pr->status);
        $po = $service->createPo($pr, ['supplier_id' => $supplier->id], [['detail_pr_id' => $line->id, 'qty_dipesan' => 100, 'harga_satuan' => 4200]], $head);
        $this->assertSame($initial, $stock->availableForBahan($paper->id));
        $detail = $po->detailPo->sole();
        $receive = function (int $passed, int $failed, ?int $claim = null) use ($service, $po, $detail, $clerk): void {
            $service->receiveFromSupplier($po->fresh(), ['tanggal_terima' => today(), 'klaim_supplier_id' => $claim], [[
                'detail_po_id' => $detail->id, 'qty_datang' => $passed + $failed, 'qty_diperiksa' => $passed + $failed,
                'qty_lolos' => $passed, 'qty_gagal' => $failed, 'catatan_qc' => 'DEMO',
            ]], $clerk);
        };
        $receive(50, 10);
        $this->assertSame($initial + 50, $stock->availableForBahan($paper->id));
        $this->assertSame(StatusPengadaan::MENUNGGU_KLAIM, $po->refresh()->status);
        $claim = $po->klaimSupplier()->sole();
        $service->confirmReturnToSupplier($claim, 10, 'Kemasan rusak', $clerk);
        $receive(10, 0, $claim->id);
        $this->assertSame(StatusPengadaan::DITERIMA_SEBAGIAN, $po->refresh()->status);
        $this->assertSame($initial + 60, $stock->availableForBahan($paper->id));
        $receive(40, 0);
        $this->assertSame(StatusPengadaan::SELESAI_TERIMA, $po->refresh()->status);
        $this->assertSame($initial + 100, $stock->availableForBahan($paper->id));
        $this->assertSame(100.0, (float) $detail->refresh()->qty_diterima_lolos);
        $this->expectException(RuntimeException::class);
        $receive(1, 0);
    }

    public function test_primary_supplier_and_active_location_do_not_adjust_inventory(): void
    {
        $material = BahanBaku::where('kode_bahan', 'BB-ART-230')->sole();
        $supplier = Supplier::where('kode_supplier', 'SUP-002')->sole();
        $before = app(StockService::class)->availableForBahan($material->id);
        $values = $material->only(['kode_bahan', 'nama', 'kategori', 'satuan_id', 'lokasi_default_id', 'stok_minimum', 'lead_time_hari', 'is_active']);
        $url = route('master.bahan.update', $material);
        $this->actingAs(User::where('email', 'kepala.gudang@paperbagabadi.test')->sole())
            ->put($url, ['supplier_id' => $supplier->id] + $values)->assertSessionHas('status');
        $this->assertSame($supplier->id, $material->supplier()->wherePivot('is_utama', true)->sole()->id);
        $this->assertSame(2, $material->supplier()->count());
        $this->put($url, ['supplier_id' => $supplier->id, 'lokasi_default_id' => app(StockService::class)->defaultQuarantineLocationId()] + $values)
            ->assertSessionHasErrors('lokasi_default_id');
        $this->assertSame($before, app(StockService::class)->availableForBahan($material->id));
    }

    public function test_material_issue_over_request_is_rejected_and_opname_requires_approval(): void
    {
        $petugas = User::query()->where('email', 'petugas.gudang@paperbagabadi.test')->firstOrFail();
        $kepalaGudang = User::query()->where('email', 'kepala.gudang@paperbagabadi.test')->firstOrFail();
        $asisten = User::query()->where('email', 'asisten@paperbagabadi.test')->firstOrFail();

        $warehouseService = app(WarehouseService::class);

        $permintaan = PermintaanBahan::query()->where('status', 'diserahkan_sebagian')->firstOrFail();
        $detailReq = $permintaan->detailPermintaan->firstOrFail();
        $sisa = (float) $detailReq->qty_diminta - (float) $detailReq->qty_diserahkan;

        try {
            $warehouseService->issueMaterials($permintaan, [[
                'detail_permintaan_bahan_id' => $detailReq->id,
                'qty_diserahkan' => $sisa + 10,
            ]], 'Agus', null, $petugas);
            $this->fail('Penyerahan melebihi sisa permintaan harus ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('melebihi sisa permintaan', $e->getMessage());
        }

        // Stock opname tidak mengubah stok sebelum disetujui Asisten Pimpinan
        $persediaan = Persediaan::query()->where('stok_fisik', '>', 50)->firstOrFail();
        $fisikAwal = (float) $persediaan->stok_fisik;

        $opname = $warehouseService->createStockOpname([[
            'persediaan_id' => $persediaan->id,
            'stok_fisik' => $fisikAwal + 12,
            'alasan' => 'Temuan selisih hitung fisik',
        ]], $persediaan->lokasi_penyimpanan_id, now()->toDateString(), null, true, $kepalaGudang);

        $this->assertSame($fisikAwal, (float) $persediaan->fresh()->stok_fisik);

        $warehouseService->approveStockOpname($opname, 'disetujui', 'Disetujui sesuai BA', $asisten);
        $this->actingAs($asisten)->post(route('gudang.opname.approve', $opname), ['decision' => 'disetujui'])->assertSessionHas('error');
        $this->assertSame($fisikAwal + 12, (float) $persediaan->fresh()->stok_fisik);
        $allocated = Persediaan::where('stok_teralokasi', '>', 0)->firstOrFail();
        $before = $allocated->stok_fisik;
        $recount = $warehouseService->createStockOpname([[
            'persediaan_id' => $allocated->id, 'stok_fisik' => 0, 'alasan' => 'Hitung ulang alokasi aktif',
        ]], $allocated->lokasi_penyimpanan_id, today()->toDateString(), null, true, $kepalaGudang);
        $url = route('gudang.opname.approve', $recount);
        $this->actingAs($petugas)->post($url, ['decision' => 'disetujui'])->assertForbidden();
        $this->actingAs($asisten)->post($url, ['decision' => 'disetujui'])->assertSessionHas('error', fn ($message) => str_contains($message, 'teralokasi'));
        $this->post($url, ['decision' => 'ditolak', 'catatan_persetujuan' => 'Perlu hitung ulang'])->assertSessionHas('status');
        $this->assertSame($asisten->id, $recount->refresh()->disetujui_oleh);
        $this->assertNotNull($recount->disetujui_at);
        $this->assertSame('Perlu hitung ulang', $recount->catatan_persetujuan);
        $this->assertSame($before, $allocated->refresh()->stok_fisik);
    }
}
