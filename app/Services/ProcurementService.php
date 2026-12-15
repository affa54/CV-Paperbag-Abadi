<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\StatusPengadaan;
use App\Events\CrossDivisionAlert;
use App\Models\BahanBaku;
use App\Models\DetailPo;
use App\Models\DetailPr;
use App\Models\DetailPenerimaanSupplier;
use App\Models\KlaimSupplier;
use App\Models\PenerimaanSupplier;
use App\Models\PenggantianSupplier;
use App\Models\Persediaan;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\ReturSupplier;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProcurementService
{
    public function __construct(protected StockService $stockService) {}

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createPr(array $data, array $items, bool $ajukan, User $actor): PurchaseRequisition
    {
        return DB::transaction(function () use ($data, $items, $ajukan, $actor) {
            if (! $items || collect($items)->duplicates('bahan_baku_id')->isNotEmpty()) {
                throw new RuntimeException('Pilih bahan berbeda pada setiap baris PR.');
            }
            $pr = PurchaseRequisition::create([
                'nomor_pr' => DocumentNumberGenerator::next('purchase_requisition', 'nomor_pr', 'PR'),
                'tanggal_pr' => $data['tanggal_pr'] ?? now()->toDateString(),
                'tanggal_dibutuhkan' => $data['tanggal_dibutuhkan'],
                'alasan' => $data['alasan'] ?? null,
                'status' => $ajukan ? StatusPengadaan::MENUNGGU_PERSETUJUAN : StatusPengadaan::DRAF,
                'dibuat_oleh' => $actor->id,
            ]);

            foreach ($items as $row) {
                $qty = (float) ($row['qty_diminta'] ?? 0);
                if ($qty <= 0) {
                    throw new RuntimeException('Jumlah PR harus positif.');
                }

                $bahan = BahanBaku::where('is_active',true)->findOrFail($row['bahan_baku_id']);

                DetailPr::create([
                    'purchase_requisition_id' => $pr->id,
                    'bahan_baku_id' => $bahan->id,
                    'satuan_id' => $bahan->satuan_id,
                    'stok_saat_pengajuan' => $this->stockService->availableForBahan($bahan->id),
                    'kebutuhan_produksi' => $this->outstandingMaterials($bahan),
                    'qty_diminta' => $qty,
                    'qty_disetujui' => 0,
                    'catatan' => $row['catatan'] ?? null,
                ]);
            }

            AuditLogger::record('buat_pr', $actor, $pr, $pr->nomor_pr);

            if ($ajukan) {
                $this->notifyPr($pr);
            }

            return $pr->load('detailPr');
        });
    }

    /**
     * Persetujuan PR oleh Asisten Pimpinan (penuh, sebagian, atau ditolak).
     *
     * @param  array<int, float>  $approvedByDetailId
     */
    public function decidePr(PurchaseRequisition $pr, array $approvedByDetailId, string $decision, ?string $catatan, User $actor): PurchaseRequisition
    {
        return DB::transaction(function () use ($pr, $approvedByDetailId, $decision, $catatan, $actor) {
            if (! $actor->hasRole(RoleCode::ASISTEN_PIMPINAN)) {
                throw new RuntimeException('Hanya Asisten Pimpinan yang berwenang menyetujui PR.');
            }

            $locked = PurchaseRequisition::query()->with('detailPr')->whereKey($pr->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== StatusPengadaan::MENUNGGU_PERSETUJUAN) {
                throw new RuntimeException('PR ini sudah diproses sebelumnya.');
            }
            if (! in_array($decision,['disetujui','ditolak'],true) ||
                ($decision === 'disetujui' && ($locked->detailPr->count() !== count($approvedByDetailId) ||
                    array_diff($locked->detailPr->modelKeys(), array_keys($approvedByDetailId))))) {
                throw new RuntimeException('Lengkapi keputusan untuk setiap baris PR.');
            }
            if ($decision === 'ditolak') {
                $locked->detailPr()->update(['qty_disetujui' => 0]);
                $locked->update([
                    'status' => StatusPengadaan::DITOLAK,
                    'disetujui_oleh' => $actor->id,
                    'disetujui_at' => now(),
                    'catatan_keputusan' => $catatan,
                ]);
            } else {
                $adaSebagian = false;
                $totalDisetujui = 0.0;

                foreach ($locked->detailPr as $detail) {
                $qtyApprove = (float) $approvedByDetailId[$detail->id];
                    if ($qtyApprove < 0 || $qtyApprove > (float) $detail->qty_diminta) {
                        throw new RuntimeException('Jumlah disetujui tidak boleh negatif atau melebihi jumlah yang diminta.');
                    }
                    $detail->update(['qty_disetujui' => $qtyApprove]);
                    $totalDisetujui += $qtyApprove;
                    if ($qtyApprove < (float) $detail->qty_diminta) {
                        $adaSebagian = true;
                    }
                }

                if ($totalDisetujui <= 0) {
                    throw new RuntimeException('Total jumlah disetujui harus lebih dari 0 untuk menyetujui PR.');
                }

                $locked->update([
                    'status' => $adaSebagian ? StatusPengadaan::DISETUJUI_SEBAGIAN : StatusPengadaan::DISETUJUI,
                    'disetujui_oleh' => $actor->id,
                    'disetujui_at' => now(),
                    'catatan_keputusan' => $catatan,
                ]);
            }

            AuditLogger::record('keputusan_pr', $actor, $locked, $locked->nomor_pr, null, ['status' => $locked->status->value]);

            return $locked->fresh('detailPr');
        });
    }

    /**
     * Penerbitan PO berdasarkan PR yang disetujui (tidak langsung menambah stok).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createPo(PurchaseRequisition $pr, array $data, array $items, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($pr, $data, $items, $actor) {
            $lockedPr = PurchaseRequisition::query()->with('detailPr')->whereKey($pr->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedPr->status, [StatusPengadaan::DISETUJUI, StatusPengadaan::DISETUJUI_SEBAGIAN], true)) {
                throw new RuntimeException('PO hanya dapat dibuat berdasarkan PR yang sudah disetujui oleh Asisten Pimpinan.');
            }
            $supplier = \App\Models\Supplier::where('is_active',true)->findOrFail($data['supplier_id']);
            if (collect($items)->duplicates('detail_pr_id')->isNotEmpty()) {
                throw new RuntimeException('Rincian PR tidak boleh berulang dalam satu PO.');
            }
            $po = PurchaseOrder::create([
                'nomor_po' => DocumentNumberGenerator::next('purchase_order', 'nomor_po', 'PO'),
                'purchase_requisition_id' => $lockedPr->id,
                'supplier_id' => $data['supplier_id'],
                'tanggal_po' => $data['tanggal_po'] ?? now()->toDateString(),
                'eta' => $data['eta'] ?? null,
                'status' => StatusPengadaan::DITERBITKAN,
                'total_nilai' => 0,
                'catatan' => $data['catatan'] ?? null,
                'dibuat_oleh' => $actor->id,
            ]);

            $totalNilai = 0.0;
            $adaItem = false;

            foreach ($items as $row) {
                $qtyPesan = (float) ($row['qty_dipesan'] ?? 0);
                if ($qtyPesan <= 0) {
                    continue;
                }

                $detailPr = DetailPr::query()
                    ->where('purchase_requisition_id', $lockedPr->id)
                    ->whereKey($row['detail_pr_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $sudahDipesan = (float) DetailPo::query()->where('detail_pr_id', $detailPr->id)->sum('qty_dipesan');
                $sisaBoleh = max(0.0, (float) $detailPr->qty_disetujui - $sudahDipesan);

                if ($qtyPesan > $sisaBoleh) {
                    throw new RuntimeException("Jumlah pesanan PO ({$qtyPesan}) melebihi sisa jumlah PR yang disetujui ({$sisaBoleh}).");
                }

                $hargaSatuan = (float) $row['harga_satuan'];
                if ($hargaSatuan < 0 || ! $supplier->bahanBaku()->whereKey($detailPr->bahan_baku_id)->where('is_active',true)->exists()) {
                    throw new RuntimeException('Periksa harga dan daftar bahan yang dipasok supplier terpilih.');
                }
                $subtotal = round($qtyPesan * $hargaSatuan, 2);
                $totalNilai += $subtotal;

                DetailPo::create([
                    'purchase_order_id' => $po->id,
                    'detail_pr_id' => $detailPr->id,
                    'bahan_baku_id' => $detailPr->bahan_baku_id,
                    'satuan_id' => $detailPr->satuan_id,
                    'qty_dipesan' => $qtyPesan,
                    'qty_diterima_lolos' => 0,
                    'harga_satuan' => $hargaSatuan,
                    'subtotal' => $subtotal,
                ]);
                $adaItem = true;
            }

            if (! $adaItem) {
                throw new RuntimeException('Masukkan minimal satu item bahan untuk diterbitkan menjadi PO.');
            }

            $po->update(['total_nilai' => $totalNilai]);

            AuditLogger::record('terbitkan_po', $actor, $po, $po->nomor_po);

            CrossDivisionAlert::dispatch(
                [RoleCode::PETUGAS_GUDANG],
                'Purchase Order Baru Diterbitkan',
                "PO {$po->nomor_po} diterbitkan untuk penerimaan supplier.",
                route('gudang.penerimaan-supplier.index'),
                $po->nomor_po,
            );

            return $po->load('detailPo');
        });
    }

    /**
     * Penerimaan barang dari supplier dan Inbound QC (mendukung penerimaan bertahap dan pengganti klaim).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function receiveFromSupplier(PurchaseOrder $po, array $data, array $items, User $actor): PenerimaanSupplier
    {
        return DB::transaction(function () use ($po, $data, $items, $actor) {
            /** @var PurchaseOrder $lockedPo */
            $lockedPo = PurchaseOrder::query()->with('detailPo.bahanBaku')->whereKey($po->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedPo->status,[StatusPengadaan::DITERBITKAN,StatusPengadaan::DITERIMA_SEBAGIAN,StatusPengadaan::MENUNGGU_KLAIM],true)) {
                throw new RuntimeException('PO ini sudah ditutup.');
            }

            $klaimId = $data['klaim_supplier_id'] ?? null;
            $isPengganti = ! empty($klaimId);
            if (collect($items)->duplicates('detail_po_id')->isNotEmpty()) {
                throw new RuntimeException('Baris PO tidak boleh diproses dua kali.');
            }
            $klaim = $isPengganti ? $lockedPo->klaimSupplier()->lockForUpdate()->findOrFail($klaimId) : null;
            $pending = isset($data['lanjutan_id']) ? DetailPenerimaanSupplier::whereHas('detailPo', fn ($q) => $q->where('purchase_order_id',$lockedPo->id))
                ->whereColumn('qty_datang','>','qty_diperiksa')->lockForUpdate()->findOrFail($data['lanjutan_id']) : null;
            if ($pending && ($isPengganti || count($items) !== 1 || $pending->penerimaanSupplier->klaim_supplier_id)) {
                throw new RuntimeException('Pilih satu baris penerimaan reguler yang belum diperiksa.');
            }
            if (! $pending && filled($data['nomor_surat_jalan_supplier'] ?? null) &&
                $lockedPo->penerimaanSupplier()->where('nomor_surat_jalan_supplier',$data['nomor_surat_jalan_supplier'])->exists()) {
                throw new RuntimeException('Surat jalan ini sudah dicatat untuk PO tersebut.');
            }
            $penerimaan = $pending?->penerimaanSupplier ?? PenerimaanSupplier::create([
                'nomor_penerimaan' => DocumentNumberGenerator::next('penerimaan_supplier', 'nomor_penerimaan', 'TRM'),
                'purchase_order_id' => $lockedPo->id,
                'klaim_supplier_id' => $klaimId,
                'jenis_penerimaan' => $isPengganti ? 'pengganti_klaim' : 'reguler',
                'tanggal_terima' => $data['tanggal_terima'] ?? now()->toDateString(),
                'nomor_surat_jalan_supplier' => $data['nomor_surat_jalan_supplier'] ?? null,
                'status' => 'selesai_qc',
                'catatan' => $data['catatan'] ?? null,
                'diterima_oleh' => $actor->id,
            ]);

            $quarantineLocationId = $this->stockService->defaultQuarantineLocationId();
            $adaItem = false;

            foreach ($items as $row) {
                $qtyDatang = (float) ($row['qty_datang'] ?? 0);
                if ($qtyDatang <= 0) {
                    continue;
                }

                $detailPo = DetailPo::query()
                    ->where('purchase_order_id', $lockedPo->id)
                    ->whereKey($row['detail_po_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $qtyDiperiksa = (float) ($row['qty_diperiksa'] ?? $qtyDatang);
                $qtyLolos = (float) ($row['qty_lolos'] ?? 0);
                $qtyGagal = (float) ($row['qty_gagal'] ?? 0);

                if (min($qtyLolos,$qtyGagal,$qtyDiperiksa) < 0 || round($qtyLolos + $qtyGagal,4) !== round($qtyDiperiksa,4) || $qtyDiperiksa > $qtyDatang) {
                    throw new RuntimeException('Jumlah lolos + gagal harus sama dengan jumlah diperiksa dan tidak melebihi jumlah datang.');
                }

                $remaining = round($detailPo->qty_dipesan - $detailPo->qty_diterima_lolos, 4);
                if ($qtyLolos > $remaining || ($qtyGagal > 0 && blank($row['catatan_qc'] ?? null))) {
                    throw new RuntimeException('Periksa sisa PO dan catat penyebab jika ada bahan gagal.');
                }
                if ($pending) {
                    if ($pending->detail_po_id !== $detailPo->id || $qtyDatang !== $qtyDiperiksa ||
                        $qtyDiperiksa > round($pending->qty_datang - $pending->qty_diperiksa, 4)) {
                        throw new RuntimeException('Jumlah melebihi sisa pemeriksaan penerimaan.');
                    }
                } elseif ($klaim) {
                    if ($klaim->detailPenerimaan->detail_po_id !== $detailPo->id ||
                        $klaim->supplier_id !== $lockedPo->supplier_id || $klaim->status === 'selesai' ||
                        $qtyDatang !== $qtyDiperiksa || $qtyDatang > $klaim->sisaPenggantian()) {
                        throw new RuntimeException('Pengganti wajib sesuai retur, baris PO asal dan diperiksa seluruhnya.');
                    }
                } else {
                    $received = $detailPo->detailPenerimaan()->whereHas('penerimaanSupplier',fn ($q) => $q->whereNull('klaim_supplier_id'))->sum('qty_datang');
                    if (round($received + $qtyDatang, 4) > (float) $detailPo->qty_dipesan) {
                        throw new RuntimeException('Jumlah datang reguler melebihi sisa PO. Gunakan klaim untuk pengganti.');
                    }
                }
                $lokasiId = (int) ($pending?->lokasi_penyimpanan_id ?? $row['lokasi_penyimpanan_id'] ?? $detailPo->bahanBaku->lokasi_default_id);
                \App\Models\LokasiPenyimpanan::where('zona','bahan_baku')->where('is_active',true)->findOrFail($lokasiId);

                if ($pending) {
                    $pending->update([
                        'qty_diperiksa' => $pending->qty_diperiksa + $qtyDiperiksa,
                        'qty_lolos' => $pending->qty_lolos + $qtyLolos,
                        'qty_gagal' => $pending->qty_gagal + $qtyGagal,
                        'catatan_qc' => trim($pending->catatan_qc."\n".($row['catatan_qc'] ?? '')),
                    ]);
                    $detailTerima = $pending;
                } else {
                $detailTerima = DetailPenerimaanSupplier::create([
                    'penerimaan_supplier_id' => $penerimaan->id,
                    'detail_po_id' => $detailPo->id,
                    'bahan_baku_id' => $detailPo->bahan_baku_id,
                    'lokasi_penyimpanan_id' => $lokasiId,
                    'qty_datang' => $qtyDatang,
                    'qty_diperiksa' => $qtyDiperiksa,
                    'qty_lolos' => $qtyLolos,
                    'qty_gagal' => $qtyGagal,
                    'kondisi' => $row['kondisi'] ?? null,
                    'catatan_qc' => $row['catatan_qc'] ?? null,
                ]);
                }
                AuditLogger::record('qc_penerimaan_supplier', $actor, $detailTerima, $penerimaan->nomor_penerimaan, null, [
                    'diperiksa'=>$qtyDiperiksa, 'lolos'=>$qtyLolos, 'gagal'=>$qtyGagal, 'lanjutan'=>(bool) $pending,
                ]);

                $item = $this->stockService->ensureItemForBahan($detailPo->bahanBaku);

                if ($qtyLolos > 0) {
                    $this->stockService->receiveGoodStock(
                        item: $item,
                        lokasiId: $lokasiId,
                        qty: $qtyLolos,
                        docType: $penerimaan->getMorphClass(),
                        docId: $penerimaan->id,
                        docNo: $penerimaan->nomor_penerimaan,
                        actor: $actor,
                        keterangan: "Inbound QC Lolos {$penerimaan->nomor_penerimaan}",
                    );

                    $detailPo->increment('qty_diterima_lolos', $qtyLolos);
                }

                if ($qtyGagal > 0) {
                    $this->stockService->receiveQuarantineStock(
                        item: $item,
                        lokasiId: $quarantineLocationId,
                        qty: $qtyGagal,
                        docType: $penerimaan->getMorphClass(),
                        docId: $penerimaan->id,
                        docNo: $penerimaan->nomor_penerimaan,
                        actor: $actor,
                        keterangan: "Inbound QC Gagal masuk karantina {$penerimaan->nomor_penerimaan}",
                    );

                    KlaimSupplier::create([
                        'nomor_klaim' => DocumentNumberGenerator::next('klaim_supplier', 'nomor_klaim', 'KLM'),
                        'penerimaan_supplier_id' => $penerimaan->id,
                        'detail_penerimaan_supplier_id' => $detailTerima->id,
                        'purchase_order_id' => $lockedPo->id,
                        'supplier_id' => $lockedPo->supplier_id,
                        'bahan_baku_id' => $detailPo->bahan_baku_id,
                        'qty_gagal' => $qtyGagal,
                        'alasan_klaim' => $row['catatan_qc'] ?? 'Gagal pemeriksaan Inbound QC.',
                        'bukti_path' => isset($row['bukti_file']) ? \App\Support\PrivateFile::store($row['bukti_file'], 'klaim_supplier') : null,
                        'tindak_lanjut' => 'retur_ganti_barang',
                        'status' => 'terbuka',
                        'dibuat_oleh' => $actor->id,
                    ]);
                }

                if ($isPengganti) {

                    PenggantianSupplier::create([
                        'klaim_supplier_id' => $klaim->id,
                        'penerimaan_supplier_id' => $penerimaan->id,
                        'qty_pengganti_lolos' => $qtyLolos,
                        'qty_pengganti_gagal' => $qtyGagal,
                        'catatan' => $row['catatan_qc'] ?? null,
                    ]);

                    if ($klaim->sisaRetur() <= 0 && $klaim->sisaPenggantian() <= 0) {
                        $klaim->update(['status' => 'selesai']);
                    }
                }

                $adaItem = true;
            }

            if (! $adaItem) {
                throw new RuntimeException('Masukkan minimal satu kuantitas barang yang diterima.');
            }
            $penerimaan->update(['status' => $penerimaan->detailPenerimaan()->whereColumn('qty_diperiksa','<','qty_datang')->exists() ? 'menunggu_qc' : 'selesai_qc']);
            $lockedPo->refresh();
            $klaimTerbuka = $lockedPo->klaimSupplier()->where('status', '!=', 'selesai')->exists();
            $semuaPenuh = $lockedPo->detailPo->every(fn ($d) => (float) $d->qty_diterima_lolos >= (float) $d->qty_dipesan);

            $poStatus = match (true) {
                $klaimTerbuka => StatusPengadaan::MENUNGGU_KLAIM,
                $semuaPenuh => StatusPengadaan::SELESAI_TERIMA,
                default => StatusPengadaan::DITERIMA_SEBAGIAN,
            };

            $lockedPo->update(['status' => $poStatus]);

            AuditLogger::record('penerimaan_supplier', $actor, $penerimaan, $penerimaan->nomor_penerimaan);

            return $penerimaan->load('detailPenerimaan');
        });
    }

    public function confirmReturnToSupplier(KlaimSupplier $klaim, float $qtyRetur, ?string $catatan, User $actor): ReturSupplier
    {
        return DB::transaction(function () use ($klaim, $qtyRetur, $catatan, $actor) {
            $lockedKlaim = KlaimSupplier::query()->with('bahanBaku')->whereKey($klaim->id)->lockForUpdate()->firstOrFail();

            if ($qtyRetur <= 0 || $lockedKlaim->status === 'selesai' || $qtyRetur > $lockedKlaim->sisaRetur()) {
                throw new RuntimeException('Jumlah retur tidak valid atau melebihi jumlah gagal klaim.');
            }

            $item = $this->stockService->ensureItemForBahan($lockedKlaim->bahanBaku);
            $quarantineLocationId = $this->stockService->defaultQuarantineLocationId();

            $persediaanKarantina = Persediaan::query()
                ->where('item_persediaan_id', $item->id)
                ->where('lokasi_penyimpanan_id', $quarantineLocationId)
                ->lockForUpdate()
                ->firstOrFail();

            $retur = ReturSupplier::create([
                'nomor_retur' => DocumentNumberGenerator::next('retur_supplier', 'nomor_retur', 'RTR'),
                'klaim_supplier_id' => $lockedKlaim->id,
                'persediaan_id' => $persediaanKarantina->id,
                'qty_retur' => $qtyRetur,
                'tanggal_retur' => now()->toDateString(),
                'status' => 'dikonfirmasi',
                'catatan' => $catatan,
                'dikonfirmasi_oleh' => $actor->id,
                'dikonfirmasi_at' => now(),
            ]);

            $this->stockService->releaseQuarantineStock(
                persediaan: $persediaanKarantina,
                qty: $qtyRetur,
                docType: $retur->getMorphClass(),
                docId: $retur->id,
                docNo: $retur->nomor_retur,
                actor: $actor,
                keterangan: "Retur barang karantina ke supplier {$lockedKlaim->nomor_klaim}",
            );

            $lockedKlaim->update(['status' => $lockedKlaim->sisaRetur() > 0 ? 'terbuka' : 'menunggu_pengganti']);

            AuditLogger::record('retur_supplier', $actor, $retur, $retur->nomor_retur);

            return $retur;
        });
    }
    public function outstandingMaterials(BahanBaku $material): float
    {
        return $material->detailBom()->whereHas('bomProduksi', fn ($q) => $q->where('is_aktif', true)
            ->whereHas('spkProduksi', fn ($s) => $s->whereNotIn('status', ['ditutup','diserahkan'])))
            ->with('bomProduksi')->get()->sum(function ($line) use ($material) {
                $issued = \App\Models\DetailPermintaanBahan::where('bahan_baku_id',$material->id)
                    ->whereHas('permintaanBahan', fn ($q) => $q->where('spk_produksi_id',$line->bomProduksi->spk_produksi_id))
                    ->sum('qty_diserahkan');
                return max(0, $line->kebutuhan_total - $issued);
            });
    }

    public function submitPr(PurchaseRequisition $pr, User $actor): void
    {
        DB::transaction(function () use ($pr, $actor) {
            $pr = PurchaseRequisition::lockForUpdate()->findOrFail($pr->id);
            if ($pr->status !== StatusPengadaan::DRAF || ! $pr->detailPr()->exists()) {
                throw new RuntimeException('Hanya draf PR berisi bahan yang dapat diajukan.');
            }
            $pr->update(['status'=>StatusPengadaan::MENUNGGU_PERSETUJUAN]);
            AuditLogger::record('ajukan_pr',$actor,$pr,$pr->nomor_pr);
            $this->notifyPr($pr);
        });
    }

    private function notifyPr(PurchaseRequisition $pr): void
    {
                CrossDivisionAlert::dispatch(
                    [RoleCode::ASISTEN_PIMPINAN],
                    'Purchase Requisition Baru Menunggu Persetujuan',
                    "PR {$pr->nomor_pr} diajukan oleh Kepala Gudang.",
                    route('gudang.pr.show', $pr),
                    $pr->nomor_pr,
                );
    }
}
