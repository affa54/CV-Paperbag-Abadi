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
        $this->assertSame($fisikAwal + 12, (float) $persediaan->fresh()->stok_fisik);
    }
}
