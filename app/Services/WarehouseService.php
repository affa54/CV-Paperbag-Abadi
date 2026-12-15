<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\StatusPengadaan;
use App\Enums\StatusPenjualan;
use App\Enums\StatusSpk;
use App\Events\CrossDivisionAlert;
use App\Models\DetailPengeluaran;
use App\Models\DetailPengembalianBahan;
use App\Models\DetailPenyerahanBahan;
use App\Models\DetailPenyiapan;
use App\Models\DetailPermintaanBahan;
use App\Models\DetailStockOpname;
use App\Models\LokasiPenyimpanan;
use App\Models\PengeluaranBarang;
use App\Models\PengembalianBahan;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use App\Models\PenyerahanBahan;
use App\Models\PenyiapanBarang;
use App\Models\PermintaanBahan;
use App\Models\Persediaan;
use App\Models\SerahTerimaProduksi;
use App\Models\StockOpname;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use App\Support\StatusHistoryLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WarehouseService
{
    public function __construct(protected StockService $stockService) {}

    /**
     * Penyerahan bahan baku oleh Petugas Gudang atas PermintaanBahan dari Produksi.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function issueMaterials(PermintaanBahan $permintaan, array $items, ?string $diterimaNama, ?string $catatan, User $actor): PenyerahanBahan
    {
        return DB::transaction(function () use ($permintaan, $items, $diterimaNama, $catatan, $actor) {
            /** @var PermintaanBahan $lockedPermintaan */
            $lockedPermintaan = PermintaanBahan::query()
                ->with('detailPermintaan.bahanBaku')
                ->whereKey($permintaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPermintaan->status === 'terpenuhi' || $lockedPermintaan->status === 'dibatalkan') {
                throw new RuntimeException('Permintaan bahan ini sudah terpenuhi atau dibatalkan.');
            }

            $penyerahan = PenyerahanBahan::create([
                'nomor_penyerahan' => DocumentNumberGenerator::next('penyerahan_bahan', 'nomor_penyerahan', 'SRB'),
                'permintaan_bahan_id' => $lockedPermintaan->id,
                'tanggal_penyerahan' => now()->toDateString(),
                'status' => 'dikonfirmasi',
                'diterima_oleh_nama' => $diterimaNama,
                'catatan' => $catatan,
                'diserahkan_oleh' => $actor->id,
                'dikonfirmasi_at' => now(),
            ]);

            $adaItem = false;
            foreach ($items as $row) {
                $qty = (float) ($row['qty_diserahkan'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $detailReq = DetailPermintaanBahan::query()
                    ->where('permintaan_bahan_id', $lockedPermintaan->id)
                    ->whereKey($row['detail_permintaan_bahan_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $sisaPermintaan = max(0.0, (float) $detailReq->qty_diminta - (float) $detailReq->qty_diserahkan);
                if ($qty > $sisaPermintaan) {
                    throw new RuntimeException("Jumlah diserahkan untuk {$detailReq->bahanBaku->nama} melebihi sisa permintaan ({$sisaPermintaan}).");
                }

                $issuedBatches = $this->stockService->issueMaterial(
                    bahan: $detailReq->bahanBaku,
                    qty: $qty,
                    docType: $penyerahan->getMorphClass(),
                    docId: $penyerahan->id,
                    docNo: $penyerahan->nomor_penyerahan,
                    actor: $actor,
                );

                foreach ($issuedBatches as $batch) {
                    DetailPenyerahanBahan::create([
                        'penyerahan_bahan_id' => $penyerahan->id,
                        'detail_permintaan_bahan_id' => $detailReq->id,
                        'persediaan_id' => $batch['persediaan']->id,
                        'qty_diserahkan' => $batch['qty'],
                    ]);
                }

                $newDiserahkan = (float) $detailReq->qty_diserahkan + $qty;
                $detailReq->update([
                    'qty_diserahkan' => $newDiserahkan,
                    'status' => $newDiserahkan >= (float) $detailReq->qty_diminta ? 'terpenuhi' : 'sebagian',
                ]);
                $adaItem = true;
            }

            if (! $adaItem) {
                throw new RuntimeException('Masukkan minimal satu kuantitas bahan yang diserahkan.');
            }

            $lockedPermintaan->refresh();
            $semuaTerpenuhi = $lockedPermintaan->detailPermintaan->every(fn ($d) => (float) $d->qty_diserahkan >= (float) $d->qty_diminta);
            $lockedPermintaan->update(['status' => $semuaTerpenuhi ? 'terpenuhi' : 'diserahkan_sebagian']);

            AuditLogger::record('serahkan_bahan_produksi', $actor, $penyerahan, $penyerahan->nomor_penyerahan);

            return $penyerahan->load('detailPenyerahan');
        });
    }

    /**
     * Konfirmasi pengembalian sisa bahan produksi oleh Petugas Gudang.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function confirmMaterialReturn(PengembalianBahan $pengembalian, array $items, ?string $catatanGudang, User $actor): PengembalianBahan
    {
        return DB::transaction(function () use ($pengembalian, $items, $catatanGudang, $actor) {
            $locked = PengembalianBahan::query()->with('detailPengembalian.bahanBaku')->whereKey($pengembalian->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'menunggu_konfirmasi') {
                throw new RuntimeException('Pengembalian bahan ini sudah dikonfirmasi.');
            }

            $this->checkLines($items, 'detail_pengembalian_bahan_id', $locked->detailPengembalian->modelKeys());
            foreach ($items as $row) {
                $detail = DetailPengembalianBahan::query()
                    ->where('pengembalian_bahan_id', $locked->id)
                    ->whereKey($row['detail_pengembalian_bahan_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $qtyLayak = (float) ($row['qty_layak'] ?? 0);
                $qtyRusak = (float) ($row['qty_rusak'] ?? 0);
                $qtyAktual = $qtyLayak + $qtyRusak;
                if (min($qtyLayak, $qtyRusak) < 0 || round($qtyAktual, 4) > (float) $detail->qty_diajukan ||
                    (round($qtyAktual, 4) < (float) $detail->qty_diajukan && blank($catatanGudang))) {
                    throw new RuntimeException('Jumlah pengembalian tidak sesuai pengajuan. Selisih wajib diberi catatan.');
                }

                $lokasiId = (int) ($row['lokasi_penyimpanan_id'] ?? $detail->bahanBaku->lokasi_default_id);
                if ($qtyLayak > 0) {
                    LokasiPenyimpanan::where('is_active', true)->where('zona', 'bahan_baku')->findOrFail($lokasiId);
                }

                $detail->update([
                    'lokasi_penyimpanan_id' => $lokasiId,
                    'qty_diterima_aktual' => $qtyAktual,
                    'qty_layak' => $qtyLayak,
                    'qty_rusak' => $qtyRusak,
                    'kondisi' => $row['kondisi'] ?? null,
                ]);

                if ($qtyLayak > 0) {
                    $item = $this->stockService->ensureItemForBahan($detail->bahanBaku);
                    $this->stockService->receiveGoodStock(
                        item: $item,
                        lokasiId: $lokasiId,
                        qty: $qtyLayak,
                        docType: $locked->getMorphClass(),
                        docId: $locked->id,
                        docNo: $locked->nomor_pengembalian,
                        actor: $actor,
                        keterangan: "Pengembalian sisa bahan layak {$locked->nomor_pengembalian}",
                    );
                }
                if ($qtyRusak > 0) {
                    $this->stockService->receiveQuarantineStock(
                        $this->stockService->ensureItemForBahan($detail->bahanBaku),
                        $this->stockService->defaultQuarantineLocationId(), $qtyRusak, $locked->getMorphClass(),
                        $locked->id, $locked->nomor_pengembalian, $actor, 'Sisa bahan rusak'
                    );
                }
            }

            $locked->update([
                'status' => 'dikonfirmasi',
                'catatan_gudang' => $catatanGudang,
                'dikonfirmasi_oleh' => $actor->id,
                'dikonfirmasi_at' => now(),
            ]);

            AuditLogger::record('konfirmasi_pengembalian_bahan', $actor, $locked, $locked->nomor_pengembalian);

            return $locked;
        });
    }

    /**
     * Penerimaan hasil produksi oleh Gudang (RESTOCK menambah Ready Stock, CUSTOM dialokasikan ke penjualan sumber).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function confirmProductionHandover(SerahTerimaProduksi $serahTerima, array $items, ?string $catatanGudang, User $actor): SerahTerimaProduksi
    {
        return DB::transaction(function () use ($serahTerima, $items, $catatanGudang, $actor) {
            /** @var SerahTerimaProduksi $locked */
            $locked = SerahTerimaProduksi::query()
                ->with(['spkProduksi.permintaanProduksi.detailPenjualan.penjualan', 'spkProduksi.produk', 'detailSerahTerima.hasilProduksi'])
                ->whereKey($serahTerima->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'menunggu_gudang') {
                throw new RuntimeException('Dokumen serah terima hasil produksi ini sudah dikonfirmasi.');
            }

            $this->checkLines($items, 'detail_serah_terima_id', $locked->detailSerahTerima->modelKeys());
            $spk = $locked->spkProduksi()->lockForUpdate()->firstOrFail();
            $spk->ensureOpen();
            $spk->ensureQualityCleared();
            $isCustom = $spk->jenis_spk === 'custom';
            $defaultLokasiId = $this->stockService->defaultFinishedGoodsLocationId($isCustom);

            $totalDiterima = 0;

            foreach ($items as $row) {
                $detailSt = $locked->detailSerahTerima->firstWhere('id', (int) $row['detail_serah_terima_id']);
                if ($detailSt->hasilProduksi->spk_produksi_id !== $spk->id || $detailSt->hasilProduksi->status !== 'menunggu_penerimaan_gudang') {
                    throw new RuntimeException('Hasil produksi tidak cocok dengan dokumen serah terima.');
                }

                $qtyDiterima = (int) $row['qty_diterima'];
                if ($qtyDiterima < 0 || $qtyDiterima > $detailSt->qty_diajukan) {
                    throw new RuntimeException('Jumlah diterima tidak valid atau melebihi jumlah yang diajukan.');
                }

                $lokasiId = (int) ($row['lokasi_penyimpanan_id'] ?? $defaultLokasiId);
                LokasiPenyimpanan::where('is_active', true)->where(fn ($q) => $q->where('zona', 'barang_jadi')->orWhere('kode_lokasi', 'ZONA-CUSTOM'))->findOrFail($lokasiId);
                $detailSt->update([
                    'lokasi_penyimpanan_id' => $lokasiId,
                    'qty_diterima' => $qtyDiterima,
                    'qty_selisih' => $detailSt->qty_diajukan - $qtyDiterima,
                ]);

                $difference = $detailSt->qty_diajukan - $qtyDiterima;
                if ($difference && blank($catatanGudang)) {
                    throw new RuntimeException('Catat penyebab selisih penerimaan.');
                }
                $result = $detailSt->hasilProduksi;
                $result->update([
                    'qty_sudah_diserahkan' => $result->qty_sudah_diserahkan - $difference,
                    'status' => $difference ? 'siap_serah' : 'diterima_gudang',
                ]);
                $totalDiterima += $qtyDiterima;

                if ($qtyDiterima <= 0) {
                    continue;
                }

                if ($isCustom) {
                    $detailPenjualan = $spk->permintaanProduksi?->detailPenjualan;
                    $penjualan = $detailPenjualan?->penjualan()->lockForUpdate()->first();
                    if (! $detailPenjualan || ! $penjualan?->canIssueReceipt()) {
                        throw new RuntimeException('SPK Custom tidak memiliki transaksi penjualan sumber yang valid.');
                    }

                    $item = $this->stockService->ensureItemForCustom($detailPenjualan);
                    $persediaan = $this->stockService->receiveGoodStock(
                        item: $item,
                        lokasiId: $lokasiId,
                        qty: $qtyDiterima,
                        docType: $locked->getMorphClass(),
                        docId: $locked->id,
                        docNo: $locked->nomor_serah_terima,
                        actor: $actor,
                        keterangan: "Penerimaan hasil produksi custom {$spk->nomor_spk}",
                    );

                    // Alokasikan langsung secara eksklusif ke transaksi pelanggan sumber.
                    $this->stockService->allocateCustomStock(
                        penjualan: $penjualan,
                        detail: $detailPenjualan,
                        persediaan: $persediaan,
                        qty: $qtyDiterima,
                        actor: $actor,
                        sourceDocType: $locked->getMorphClass(),
                        sourceDocId: $locked->id,
                        sourceDocNo: $locked->nomor_serah_terima,
                    );
                } else {
                    if (! $spk->produk) {
                        throw new RuntimeException('SPK RESTOCK tidak memiliki referensi produk katalog.');
                    }
                    $item = $this->stockService->ensureItemForProduk($spk->produk);
                    $this->stockService->receiveGoodStock(
                        item: $item,
                        lokasiId: $lokasiId,
                        qty: $qtyDiterima,
                        docType: $locked->getMorphClass(),
                        docId: $locked->id,
                        docNo: $locked->nomor_serah_terima,
                        actor: $actor,
                        keterangan: "Penerimaan hasil produksi RESTOCK {$spk->nomor_spk}",
                    );
                }
            }

            // Jika custom, buat instruksi penyiapan barang (picking & packing) bagi Gudang.
            $complete = $spk->jumlah_selesai_baik + $spk->jumlah_rusak_permanen === $spk->jumlah_target
                && ! $spk->hasilProduksi()->where('status', '!=', 'diterima_gudang')->exists();
            if ($isCustom && $complete && $spk->jumlah_selesai_baik < $spk->permintaanProduksi->detailPenjualan->jumlah_pcs) {
                $source = $spk->permintaanProduksi->detailPenjualan;
                $source->update(['status_pemenuhan' => 'kurang_target']);
                $message = "Gudang menerima {$spk->jumlah_selesai_baik} dari {$source->jumlah_pcs} tas. Penyiapan ditahan.";
                StatusHistoryLogger::record($source->penjualan, $source->penjualan->nomor_penjualan, null, $source->penjualan->status->value, $message, $actor);
                CrossDivisionAlert::dispatch([RoleCode::ADMIN_PENJUALAN], 'Jumlah produksi kurang', $message, route('penjualan.show', $source->penjualan), $locked->nomor_serah_terima);
            } elseif ($isCustom && $complete && $totalDiterima > 0) {
                $penjualan = $spk->permintaanProduksi->detailPenjualan->penjualan;
                $penjualan->load('alokasiStok');

                $penyiapan = PenyiapanBarang::create([
                    'nomor_penyiapan' => DocumentNumberGenerator::next('penyiapan_barang', 'nomor_penyiapan', 'PNY'),
                    'penjualan_id' => $penjualan->id,
                    'status' => 'menunggu_picking',
                ]);

                foreach ($penjualan->alokasiStok->where('status', 'aktif') as $alokasi) {
                    DetailPenyiapan::create([
                        'penyiapan_barang_id' => $penyiapan->id,
                        'detail_penjualan_id' => $alokasi->detail_penjualan_id,
                        'alokasi_stok_id' => $alokasi->id,
                        'persediaan_id' => $alokasi->persediaan_id,
                        'qty_diperlukan' => (int) $alokasi->qty_dialokasikan,
                    ]);
                }

                $penjualan->detailPenjualan()->update(['status_pemenuhan' => 'siap_dikirim']);
                $penjualan->update(['status' => StatusPenjualan::DIPROSES_GUDANG]);

                StatusHistoryLogger::record($penjualan, $penjualan->nomor_penjualan, null, StatusPenjualan::DIPROSES_GUDANG->value, "Hasil produksi custom diterima Gudang ({$locked->nomor_serah_terima}) dan dialokasikan untuk penyiapan {$penyiapan->nomor_penyiapan}.", $actor);
            }

            $locked->update([
                'status' => 'diterima_gudang',
                'catatan_gudang' => $catatanGudang,
                'diterima_oleh' => $actor->id,
                'diterima_at' => now(),
            ]);

            $spk->update(['status' => $complete ? StatusSpk::DISERAHKAN : StatusSpk::BERJALAN]);

            AuditLogger::record('terima_hasil_produksi', $actor, $locked, $locked->nomor_serah_terima);

            return $locked;
        });
    }

    /**
     * Picking & Packing tanpa mengurangi stok fisik.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function updatePickingPacking(PenyiapanBarang $penyiapan, array $items, ?string $catatanKemasan, User $actor): PenyiapanBarang
    {
        return DB::transaction(function () use ($penyiapan, $items, $catatanKemasan, $actor) {
            $locked = PenyiapanBarang::query()->with('detailPenyiapan')->whereKey($penyiapan->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, ['selesai', 'dibatalkan'], true)) {
                throw new RuntimeException('Dokumen penyiapan ini sudah selesai atau dibatalkan.');
            }

            $this->checkLines($items, 'detail_penyiapan_id', $locked->detailPenyiapan->modelKeys());
            if (! $locked->penjualan->canIssueReceipt()) {
                throw new RuntimeException('Penjualan tidak aktif atau menunggu pembatalan.');
            }
            foreach ($items as $row) {
                $detail = $locked->detailPenyiapan->find($row['detail_penyiapan_id']);

                $qtyAmbil = (int) ($row['qty_diambil'] ?? $detail->qty_diperlukan);
                $qtyKemas = (int) ($row['qty_dikemas'] ?? $qtyAmbil);

                if (min($qtyAmbil, $qtyKemas) < 0 || $qtyAmbil > $detail->qty_diperlukan || $qtyKemas > $qtyAmbil) {
                    throw new RuntimeException('Jumlah diambil/dikemas tidak boleh melebihi jumlah yang dialokasikan.');
                }

                $detail->update([
                    'qty_diambil' => $qtyAmbil,
                    'qty_dikemas' => $qtyKemas,
                    'checklist_picking' => ($row['checklist_picking'] ?? true) && $qtyAmbil === $detail->qty_diperlukan,
                    'checklist_packing' => ($row['checklist_packing'] ?? true) && $qtyKemas === $detail->qty_diperlukan,
                    'kondisi_kemasan' => $row['kondisi_kemasan'] ?? 'Baik & Rapi',
                ]);
            }

            $locked->refresh();
            $allReady = $locked->detailPenyiapan->every(fn ($d) => $d->checklist_picking && $d->checklist_packing && $d->qty_dikemas === $d->qty_diperlukan);

            $locked->update([
                'petugas_id' => $actor->id,
                'picking_selesai_at' => $locked->detailPenyiapan->every('checklist_picking') ? now() : null,
                'packing_selesai_at' => $allReady ? now() : null,
                'catatan_kemasan' => $catatanKemasan,
                'status' => $allReady ? 'siap_dikeluarkan' : 'packing',
            ]);

            AuditLogger::record('picking_packing', $actor, $locked, $locked->nomor_penyiapan);

            return $locked;
        });
    }

    /**
     * Dispatch barang: kurangi stok fisik, selesaikan alokasi, buat mutasi & Surat Jalan, beritahu Penjualan.
     */
    public function confirmDispatch(PenyiapanBarang $penyiapan, array $data, User $actor): PengeluaranBarang
    {
        return DB::transaction(function () use ($penyiapan, $data, $actor) {
            /** @var PenyiapanBarang $locked */
            $locked = PenyiapanBarang::query()->with(['penjualan', 'detailPenyiapan.alokasiStok'])->whereKey($penyiapan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'selesai') {
                throw new RuntimeException('Pengeluaran barang untuk penyiapan ini sudah dikonfirmasi sebelumnya.');
            }

            if ($locked->status !== 'siap_dikeluarkan') {
                throw new RuntimeException('Selesaikan checklist picking & packing hingga status Siap Dikeluarkan terlebih dahulu.');
            }
            $sale = Penjualan::lockForUpdate()->findOrFail($locked->penjualan_id);
            if (! $sale->canIssueReceipt() || $locked->detailPenyiapan->isEmpty() || blank($data['pihak_penerima_gudang'] ?? null)) {
                throw new RuntimeException('Periksa status transaksi, isi penyiapan, dan penerima barang.');
            }
            if ($sale->detailPenjualan->contains(fn ($line) => $locked->detailPenyiapan->where('detail_penjualan_id', $line->id)->sum('qty_dikemas') != $line->jumlah_pcs)) {
                throw new RuntimeException('Jumlah dikemas belum memenuhi seluruh pesanan.');
            }
            PaymentTerms::enforce($sale, true);
            if ($sale->pengeluaranBarang()->exists() || ! $sale->pengiriman()->whereNull('pengeluaran_barang_id')->exists()) {
                throw new RuntimeException('Dokumen pengiriman tidak tersedia atau barang sudah keluar.');
            }
            $pengeluaran = PengeluaranBarang::create([
                'nomor_pengeluaran' => DocumentNumberGenerator::next('pengeluaran_barang', 'nomor_pengeluaran', 'KLR'),
                'nomor_surat_jalan' => DocumentNumberGenerator::next('pengeluaran_barang', 'nomor_surat_jalan', 'SJ'),
                'penyiapan_barang_id' => $locked->id,
                'penjualan_id' => $locked->penjualan_id,
                'tanggal_keluar' => $data['tanggal_keluar'] ?? now()->toDateString(),
                'pihak_penerima_gudang' => $data['pihak_penerima_gudang'],
                'supir_atau_kurir' => $data['supir_atau_kurir'] ?? null,
                'status' => 'dikonfirmasi',
                'catatan' => $data['catatan'] ?? null,
                'dikonfirmasi_oleh' => $actor->id,
                'dikonfirmasi_at' => now(),
            ]);

            foreach ($locked->detailPenyiapan as $detailSiap) {
                $qtyKeluar = $detailSiap->qty_dikemas;
                if (! $detailSiap->checklist_packing || ! $detailSiap->checklist_picking ||
                    $qtyKeluar !== $detailSiap->qty_diperlukan || $detailSiap->qty_diambil !== $qtyKeluar ||
                    $detailSiap->alokasiStok->penjualan_id !== $sale->id) {
                    throw new RuntimeException('Penyiapan belum sesuai alokasi penjualan.');
                }

                $this->stockService->dispatchAllocatedStock(
                    alokasi: $detailSiap->alokasiStok,
                    qtyKeluar: $qtyKeluar,
                    docType: $pengeluaran->getMorphClass(),
                    docId: $pengeluaran->id,
                    docNo: $pengeluaran->nomor_pengeluaran,
                    actor: $actor,
                );

                DetailPengeluaran::create([
                    'pengeluaran_barang_id' => $pengeluaran->id,
                    'detail_penyiapan_id' => $detailSiap->id,
                    'alokasi_stok_id' => $detailSiap->alokasi_stok_id,
                    'persediaan_id' => $detailSiap->persediaan_id,
                    'qty_keluar' => $qtyKeluar,
                ]);
            }

            $locked->update(['status' => 'selesai']);

            $penjualan = $locked->penjualan;
            $pengiriman = Pengiriman::query()->where('penjualan_id', $penjualan->id)->first();
            $statusKirim = $penjualan->metode_penyerahan === 'ambil_sendiri' ? 'siap_diambil' : 'dalam_pengiriman';

            if ($pengiriman) {
                $pengiriman->update([
                    'pengeluaran_barang_id' => $pengeluaran->id,
                    'pihak_pengirim' => $data['supir_atau_kurir'] ?? $pengiriman->pihak_pengirim,
                    'tanggal_kirim' => $pengeluaran->tanggal_keluar,
                    'status' => $statusKirim,
                ]);
            }

            // Barang keluar TIDAK otomatis berarti pelanggan telah menerima barang.
            $penjualan->update([
                'status' => $penjualan->metode_penyerahan === 'ambil_sendiri'
                    ? StatusPenjualan::SIAP_DIAMBIL
                    : StatusPenjualan::DIKIRIM,
            ]);

            StatusHistoryLogger::record(
                $penjualan,
                $penjualan->nomor_penjualan,
                null,
                $penjualan->status->value,
                "Barang dikeluarkan oleh Gudang ({$pengeluaran->nomor_surat_jalan}). Menunggu bukti penerimaan pelanggan.",
                $actor,
            );

            AuditLogger::record('dispatch_barang', $actor, $pengeluaran, $pengeluaran->nomor_surat_jalan);

            CrossDivisionAlert::dispatch(
                [RoleCode::ADMIN_PENJUALAN],
                'Barang Telah Dikeluarkan Gudang',
                "Surat Jalan {$pengeluaran->nomor_surat_jalan} untuk {$penjualan->nomor_penjualan} telah terbit. Pantau hingga diterima pelanggan.",
                route('penjualan.show', $penjualan),
                $pengeluaran->nomor_surat_jalan,
            );

            return $pengeluaran->load('detailPengeluaran');
        });
    }

    /**
     * Mencatat Stock Opname dan mengajukan penyesuaian stok (tidak mengubah stok tanpa persetujuan).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createStockOpname(array $items, ?int $lokasiId, string $tanggal, ?string $catatan, bool $ajukan, User $actor): StockOpname
    {
        return DB::transaction(function () use ($items, $lokasiId, $tanggal, $catatan, $ajukan, $actor) {
            if (! $items || collect($items)->duplicates('persediaan_id')->isNotEmpty()) {
                throw new RuntimeException('Setiap saldo hanya boleh dihitung sekali.');
            }
            $opname = StockOpname::create([
                'nomor_opname' => DocumentNumberGenerator::next('stock_opname', 'nomor_opname', 'OPN'),
                'tanggal_opname' => $tanggal,
                'lokasi_penyimpanan_id' => $lokasiId,
                'status' => $ajukan ? StatusPengadaan::MENUNGGU_PERSETUJUAN : StatusPengadaan::DRAF,
                'catatan' => $catatan,
                'dibuat_oleh' => $actor->id,
            ]);

            foreach ($items as $row) {
                $persediaan = Persediaan::lockForUpdate()->findOrFail($row['persediaan_id']);
                if ($lokasiId && $lokasiId !== $persediaan->lokasi_penyimpanan_id) {
                    throw new RuntimeException('Saldo tidak sesuai lokasi opname.');
                }
                $stokSistem = (float) $persediaan->stok_fisik;
                $stokFisik = (float) $row['stok_fisik'];
                if ($stokFisik < 0 || ($stokFisik !== $stokSistem && blank($row['alasan'] ?? null))) {
                    throw new RuntimeException('Periksa jumlah fisik dan isi alasan selisih.');
                }

                DetailStockOpname::create([
                    'stock_opname_id' => $opname->id,
                    'persediaan_id' => $persediaan->id,
                    'stok_sistem' => $stokSistem,
                    'stok_fisik' => $stokFisik,
                    'selisih' => $stokFisik - $stokSistem,
                    'alasan' => $row['alasan'] ?? null,
                ]);
            }

            AuditLogger::record('buat_stock_opname', $actor, $opname, $opname->nomor_opname);

            if ($ajukan) {
                CrossDivisionAlert::dispatch(
                    [RoleCode::ASISTEN_PIMPINAN],
                    'Pengajuan Penyesuaian Stock Opname',
                    "Stock Opname {$opname->nomor_opname} menunggu persetujuan Asisten Pimpinan.",
                    route('gudang.opname.index'),
                    $opname->nomor_opname,
                );
            }

            return $opname->load('detailOpname');
        });
    }

    public function approveStockOpname(StockOpname $opname, string $decision, ?string $catatan, User $actor): StockOpname
    {
        return DB::transaction(function () use ($opname, $decision, $catatan, $actor) {
            if (! $actor->hasRole(RoleCode::ASISTEN_PIMPINAN)) {
                throw new RuntimeException('Hanya Asisten Pimpinan yang berwenang menyetujui penyesuaian stok.');
            }

            $locked = StockOpname::query()->with('detailOpname.persediaan')->whereKey($opname->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== StatusPengadaan::MENUNGGU_PERSETUJUAN) {
                throw new RuntimeException('Pengajuan stock opname ini sudah diputuskan.');
            }

            if ($decision === 'disetujui') {
                foreach ($locked->detailOpname as $detail) {
                    $balance = Persediaan::lockForUpdate()->findOrFail($detail->persediaan_id);
                    if ($balance->stok_fisik !== $detail->stok_sistem) {
                        throw new RuntimeException('Saldo telah berubah sejak opname. Lakukan penghitungan ulang.');
                    }
                    $selisih = (float) $detail->selisih;
                    if ($selisih != 0.0) {
                        $this->stockService->applyStockAdjustment(
                            persediaan: $detail->persediaan,
                            selisih: $selisih,
                            docType: $locked->getMorphClass(),
                            docId: $locked->id,
                            docNo: $locked->nomor_opname,
                            actor: $actor,
                            keterangan: $detail->alasan ?? "Penyesuaian stock opname {$locked->nomor_opname}",
                        );
                    }
                }
                $newStatus = StatusPengadaan::DISETUJUI;
            } else {
                $newStatus = StatusPengadaan::DITOLAK;
            }

            $locked->update([
                'status' => $newStatus,
                'disetujui_oleh' => $actor->id,
                'disetujui_at' => now(),
                'catatan_persetujuan' => $catatan,
            ]);

            AuditLogger::record('keputusan_stock_opname', $actor, $locked, $locked->nomor_opname, ['status' => 'menunggu_persetujuan'], ['status' => $newStatus->value]);

            return $locked;
        });
    }

    private function checkLines(array $items, string $key, array $expected): void
    {
        $given = array_map('intval', array_column($items, $key));
        sort($given);
        sort($expected);
        if (! $expected || $expected !== $given || count($given) !== count($items)) {
            throw new RuntimeException('Periksa seluruh baris dokumen. Setiap baris harus diproses tepat satu kali.');
        }
    }
}
