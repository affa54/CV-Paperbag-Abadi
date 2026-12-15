<?php

namespace App\Services;

use App\Enums\JenisMutasiStok;
use App\Models\AlokasiStok;
use App\Models\BahanBaku;
use App\Models\DetailPenjualan;
use App\Models\ItemPersediaan;
use App\Models\LokasiPenyimpanan;
use App\Models\MutasiStok;
use App\Models\Penjualan;
use App\Models\Persediaan;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class StockService
{
    public function ensureItemForBahan(BahanBaku $bahan): ItemPersediaan
    {
        return ItemPersediaan::query()->firstOrCreate(
            ['bahan_baku_id' => $bahan->id, 'jenis_item' => 'bahan_baku'],
            [
                'kode_item' => 'BB-'.$bahan->kode_bahan,
                'satuan_id' => $bahan->satuan_id,
            ]
        );
    }

    public function ensureItemForProduk(Produk $produk): ItemPersediaan
    {
        return ItemPersediaan::query()->firstOrCreate(
            ['produk_id' => $produk->id, 'jenis_item' => 'ready_stock'],
            [
                'kode_item' => 'RS-'.$produk->kode_produk,
                'satuan_id' => $produk->satuan_id,
            ]
        );
    }

    public function ensureItemForCustom(DetailPenjualan $detail): ItemPersediaan
    {
        $pcsSatuanId = Satuan::query()->where('kode', 'PCS')->value('id')
            ?? Satuan::query()->value('id');

        return ItemPersediaan::query()->firstOrCreate(
            ['detail_penjualan_id' => $detail->id, 'jenis_item' => 'custom'],
            [
                'kode_item' => 'CS-'.$detail->penjualan->nomor_penjualan.'-'.$detail->id,
                'produk_id' => $detail->produk_id,
                'satuan_id' => $pcsSatuanId,
            ]
        );
    }

    public function getOrCreatePersediaan(ItemPersediaan $item, int $lokasiId): Persediaan
    {
        $persediaan = Persediaan::query()
            ->where('item_persediaan_id', $item->id)
            ->where('lokasi_penyimpanan_id', $lokasiId)
            ->lockForUpdate()
            ->first();

        if ($persediaan) {
            return $persediaan;
        }

        return Persediaan::create([
            'item_persediaan_id' => $item->id,
            'lokasi_penyimpanan_id' => $lokasiId,
            'stok_fisik' => 0,
            'stok_layak' => 0,
            'stok_teralokasi' => 0,
            'stok_karantina' => 0,
        ]);
    }

    public function availableForProduk(int $produkId): int
    {
        return $this->availableByProduct([$produkId])->get($produkId, 0);
    }

    /** @param Collection<int, Produk> $products */
    public function loadProductStock(Collection $products): void
    {
        $balances = $this->availableByProduct($products->pluck('id')->all());
        foreach ($products as $product) {
            $product->setAttribute('stok_tersedia_live', $balances->get($product->id, 0));
        }
    }

    /** @return Collection<int, int> */
    private function availableByProduct(array $productIds): Collection
    {
        return Persediaan::query()
            ->join('item_persediaan as item', 'persediaan.item_persediaan_id', '=', 'item.id')
            ->where('item.jenis_item', 'ready_stock')
            ->whereIn('item.produk_id', $productIds)
            ->groupBy('item.produk_id')
            ->selectRaw('item.produk_id, SUM(persediaan.stok_layak - persediaan.stok_teralokasi) as tersedia')
            ->pluck('tersedia', 'produk_id')
            ->map(fn ($quantity): int => max(0, (int) floor((float) $quantity)));
    }

    public function availableForBahan(int $bahanId): float
    {
        $total = Persediaan::query()
            ->whereHas('itemPersediaan', fn ($q) => $q->where('jenis_item', 'bahan_baku')->where('bahan_baku_id', $bahanId))
            ->selectRaw('COALESCE(SUM(stok_layak - stok_teralokasi), 0) as tersedia')
            ->value('tersedia');

        return max(0.0, (float) $total);
    }

    /**
     * Mengalokasikan stok Ready Stock dengan row-level locking agar bebas overselling.
     */
    public function allocateReadyStock(
        Penjualan $penjualan,
        DetailPenjualan $detail,
        int $qty,
        User $actor,
    ): void {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah alokasi harus lebih dari 0.');
        }

        $produk = $detail->produk;
        if (! $produk) {
            throw new RuntimeException('Detail penjualan tidak memiliki referensi produk katalog.');
        }

        DB::transaction(function () use ($penjualan, $detail, $produk, $qty, $actor) {
            $this->validateAllocation($penjualan, $detail, $qty, 'ready_stock');
            $item = $this->ensureItemForProduk($produk);

            $rows = Persediaan::query()
                ->where('item_persediaan_id', $item->id)
                ->whereRaw('(stok_layak - stok_teralokasi) > 0')
                ->orderByDesc(DB::raw('stok_layak - stok_teralokasi'))
                ->lockForUpdate()
                ->get();

            $totalAvailable = $rows->sum(fn (Persediaan $p) => max(0.0, (float) $p->stok_layak - (float) $p->stok_teralokasi));
            if ($totalAvailable < $qty) {
                throw new RuntimeException(
                    "Stok tersedia produk {$produk->nama} tidak mencukupi (tersedia: ".(int) $totalAvailable." pcs, dibutuhkan: {$qty} pcs)."
                );
            }

            $remaining = (float) $qty;
            foreach ($rows as $persediaan) {
                if ($remaining <= 0) {
                    break;
                }

                $avail = max(0.0, (float) $persediaan->stok_layak - (float) $persediaan->stok_teralokasi);
                if ($avail <= 0) {
                    continue;
                }

                $take = min($remaining, $avail);

                $beforeFisik = (float) $persediaan->stok_fisik;
                $beforeLayak = (float) $persediaan->stok_layak;
                $beforeKarantina = (float) $persediaan->stok_karantina;

                $persediaan->increment('stok_teralokasi', $take);

                AlokasiStok::create([
                    'penjualan_id' => $penjualan->id,
                    'detail_penjualan_id' => $detail->id,
                    'persediaan_id' => $persediaan->id,
                    'qty_dialokasikan' => $take,
                    'qty_dikeluarkan' => 0,
                    'status' => 'aktif',
                    'dialokasikan_oleh' => $actor->id,
                    'dialokasikan_at' => now(),
                ]);

                $this->recordMutation(
                    persediaan: $persediaan,
                    jenis: JenisMutasiStok::ALOKASI,
                    qty: $take,
                    beforeFisik: $beforeFisik,
                    afterFisik: $beforeFisik,
                    beforeLayak: $beforeLayak,
                    afterLayak: $beforeLayak,
                    beforeKarantina: $beforeKarantina,
                    afterKarantina: $beforeKarantina,
                    docType: $penjualan->getMorphClass(),
                    docId: $penjualan->id,
                    docNo: $penjualan->nomor_penjualan,
                    keterangan: "Alokasi stok untuk penjualan {$penjualan->nomor_penjualan}",
                    actor: $actor,
                );

                $remaining -= $take;
            }
        });
    }

    /**
     * Mengalokasikan hasil produksi Custom langsung ke transaksi penjualan sumbernya.
     */
    public function allocateCustomStock(
        Penjualan $penjualan,
        DetailPenjualan $detail,
        Persediaan $persediaan,
        int $qty,
        User $actor,
        string $sourceDocType,
        int $sourceDocId,
        string $sourceDocNo,
    ): void {
        if ($qty <= 0) {
            return;
        }

        DB::transaction(function () use ($penjualan, $detail, $persediaan, $qty, $actor, $sourceDocType, $sourceDocId, $sourceDocNo) {
            $locked = Persediaan::query()->whereKey($persediaan->id)->lockForUpdate()->firstOrFail();
            $this->validateAllocation($penjualan, $detail, $qty, 'custom');
            if ($locked->itemPersediaan->jenis_item !== 'custom' || $locked->itemPersediaan->detail_penjualan_id !== $detail->id) {
                throw new RuntimeException('Stok Custom terikat pada detail penjualan sumber.');
            }

            $avail = max(0.0, (float) $locked->stok_layak - (float) $locked->stok_teralokasi);
            if ($avail < $qty) {
                throw new RuntimeException('Stok layak custom tidak mencukupi untuk dialokasikan.');
            }

            $locked->increment('stok_teralokasi', $qty);

            AlokasiStok::create([
                'penjualan_id' => $penjualan->id,
                'detail_penjualan_id' => $detail->id,
                'persediaan_id' => $locked->id,
                'qty_dialokasikan' => $qty,
                'qty_dikeluarkan' => 0,
                'status' => 'aktif',
                'dialokasikan_oleh' => $actor->id,
                'dialokasikan_at' => now(),
            ]);

            $this->recordMutation(
                persediaan: $locked,
                jenis: JenisMutasiStok::ALOKASI,
                qty: $qty,
                beforeFisik: (float) $locked->stok_fisik,
                afterFisik: (float) $locked->stok_fisik,
                beforeLayak: (float) $locked->stok_layak,
                afterLayak: (float) $locked->stok_layak,
                beforeKarantina: (float) $locked->stok_karantina,
                afterKarantina: (float) $locked->stok_karantina,
                docType: $sourceDocType,
                docId: $sourceDocId,
                docNo: $sourceDocNo,
                keterangan: "Alokasi eksklusif produk custom untuk {$penjualan->nomor_penjualan}",
                actor: $actor,
            );
        });
    }

    public function releaseAllocation(
        AlokasiStok $alokasi,
        string $docType,
        int $docId,
        string $docNo,
        User $actor,
        string $keterangan,
    ): void {
        DB::transaction(function () use ($alokasi, $docType, $docId, $docNo, $actor, $keterangan) {
            $lockedAlokasi = AlokasiStok::query()->whereKey($alokasi->id)->lockForUpdate()->firstOrFail();

            if ($lockedAlokasi->status === 'dilepas' || $lockedAlokasi->status === 'selesai') {
                return;
            }

            $sisaAlokasi = max(0.0, (float) $lockedAlokasi->qty_dialokasikan - (float) $lockedAlokasi->qty_dikeluarkan);
            if ($sisaAlokasi <= 0) {
                $lockedAlokasi->update(['status' => 'selesai']);

                return;
            }

            $lockedPersediaan = Persediaan::query()->whereKey($lockedAlokasi->persediaan_id)->lockForUpdate()->firstOrFail();
            if ($sisaAlokasi > (float) $lockedPersediaan->stok_teralokasi) {
                throw new RuntimeException('Saldo alokasi tidak sesuai, periksa kartu stok.');
            }
            $releaseQty = $sisaAlokasi;

            $lockedPersediaan->decrement('stok_teralokasi', $releaseQty);
            $lockedAlokasi->update(['status' => 'dilepas']);

            $this->recordMutation(
                persediaan: $lockedPersediaan,
                jenis: JenisMutasiStok::LEPAS_ALOKASI,
                qty: $releaseQty,
                beforeFisik: (float) $lockedPersediaan->stok_fisik,
                afterFisik: (float) $lockedPersediaan->stok_fisik,
                beforeLayak: (float) $lockedPersediaan->stok_layak,
                afterLayak: (float) $lockedPersediaan->stok_layak,
                beforeKarantina: (float) $lockedPersediaan->stok_karantina,
                afterKarantina: (float) $lockedPersediaan->stok_karantina,
                docType: $docType,
                docId: $docId,
                docNo: $docNo,
                keterangan: $keterangan,
                actor: $actor,
            );
        });
    }

    public function dispatchAllocatedStock(
        AlokasiStok $alokasi,
        float $qtyKeluar,
        string $docType,
        int $docId,
        string $docNo,
        User $actor,
    ): void {
        if ($qtyKeluar <= 0) {
            throw new InvalidArgumentException('Jumlah keluar harus lebih dari 0.');
        }

        DB::transaction(function () use ($alokasi, $qtyKeluar, $docType, $docId, $docNo, $actor) {
            $lockedAlokasi = AlokasiStok::query()->whereKey($alokasi->id)->lockForUpdate()->firstOrFail();
            $sisaAlokasi = (float) $lockedAlokasi->qty_dialokasikan - (float) $lockedAlokasi->qty_dikeluarkan;

            if (! in_array($lockedAlokasi->status, ['aktif', 'sebagian_keluar'], true) || $qtyKeluar > $sisaAlokasi) {
                throw new RuntimeException('Jumlah barang keluar melebihi sisa alokasi aktif.');
            }

            $lockedPersediaan = Persediaan::query()->whereKey($lockedAlokasi->persediaan_id)->lockForUpdate()->firstOrFail();

            if ($lockedPersediaan->stok_teralokasi < $qtyKeluar || (float) $lockedPersediaan->stok_fisik < $qtyKeluar || (float) $lockedPersediaan->stok_layak < $qtyKeluar) {
                throw new RuntimeException('Stok fisik/layak tidak mencukupi untuk pengeluaran barang.');
            }

            $beforeFisik = (float) $lockedPersediaan->stok_fisik;
            $beforeLayak = (float) $lockedPersediaan->stok_layak;
            $beforeKarantina = (float) $lockedPersediaan->stok_karantina;

            $lockedPersediaan->stok_fisik = $beforeFisik - $qtyKeluar;
            $lockedPersediaan->stok_layak = $beforeLayak - $qtyKeluar;
            $lockedPersediaan->stok_teralokasi = max(0.0, (float) $lockedPersediaan->stok_teralokasi - $qtyKeluar);
            $lockedPersediaan->save();

            $newDikeluarkan = (float) $lockedAlokasi->qty_dikeluarkan + $qtyKeluar;
            $lockedAlokasi->qty_dikeluarkan = $newDikeluarkan;
            $lockedAlokasi->status = ($newDikeluarkan >= (float) $lockedAlokasi->qty_dialokasikan)
                ? 'selesai'
                : 'sebagian_keluar';
            $lockedAlokasi->save();

            $this->recordMutation(
                persediaan: $lockedPersediaan,
                jenis: JenisMutasiStok::KELUAR,
                qty: $qtyKeluar,
                beforeFisik: $beforeFisik,
                afterFisik: (float) $lockedPersediaan->stok_fisik,
                beforeLayak: $beforeLayak,
                afterLayak: (float) $lockedPersediaan->stok_layak,
                beforeKarantina: $beforeKarantina,
                afterKarantina: $beforeKarantina,
                docType: $docType,
                docId: $docId,
                docNo: $docNo,
                keterangan: "Pengeluaran barang {$docNo}",
                actor: $actor,
            );
        });
    }

    public function receiveGoodStock(
        ItemPersediaan $item,
        int $lokasiId,
        float $qty,
        string $docType,
        int $docId,
        string $docNo,
        User $actor,
        ?string $keterangan = null,
    ): Persediaan {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah penerimaan stok harus lebih dari 0.');
        }

        return DB::transaction(function () use ($item, $lokasiId, $qty, $docType, $docId, $docNo, $actor, $keterangan) {
            $persediaan = $this->getOrCreatePersediaan($item, $lokasiId);

            $beforeFisik = (float) $persediaan->stok_fisik;
            $beforeLayak = (float) $persediaan->stok_layak;
            $beforeKarantina = (float) $persediaan->stok_karantina;

            $persediaan->stok_fisik = $beforeFisik + $qty;
            $persediaan->stok_layak = $beforeLayak + $qty;
            $persediaan->save();

            $this->recordMutation(
                persediaan: $persediaan,
                jenis: JenisMutasiStok::MASUK,
                qty: $qty,
                beforeFisik: $beforeFisik,
                afterFisik: (float) $persediaan->stok_fisik,
                beforeLayak: $beforeLayak,
                afterLayak: (float) $persediaan->stok_layak,
                beforeKarantina: $beforeKarantina,
                afterKarantina: $beforeKarantina,
                docType: $docType,
                docId: $docId,
                docNo: $docNo,
                keterangan: $keterangan ?? "Penerimaan stok layak {$docNo}",
                actor: $actor,
            );

            return $persediaan;
        });
    }

    public function receiveQuarantineStock(
        ItemPersediaan $item,
        int $lokasiId,
        float $qty,
        string $docType,
        int $docId,
        string $docNo,
        User $actor,
        ?string $keterangan = null,
    ): Persediaan {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah karantina harus lebih dari 0.');
        }

        return DB::transaction(function () use ($item, $lokasiId, $qty, $docType, $docId, $docNo, $actor, $keterangan) {
            $persediaan = $this->getOrCreatePersediaan($item, $lokasiId);

            $beforeFisik = (float) $persediaan->stok_fisik;
            $beforeLayak = (float) $persediaan->stok_layak;
            $beforeKarantina = (float) $persediaan->stok_karantina;

            $persediaan->stok_fisik = $beforeFisik + $qty;
            $persediaan->stok_karantina = $beforeKarantina + $qty;
            $persediaan->save();

            $this->recordMutation(
                persediaan: $persediaan,
                jenis: JenisMutasiStok::KARANTINA_MASUK,
                qty: $qty,
                beforeFisik: $beforeFisik,
                afterFisik: (float) $persediaan->stok_fisik,
                beforeLayak: $beforeLayak,
                afterLayak: $beforeLayak,
                beforeKarantina: $beforeKarantina,
                afterKarantina: (float) $persediaan->stok_karantina,
                docType: $docType,
                docId: $docId,
                docNo: $docNo,
                keterangan: $keterangan ?? "Masuk karantina {$docNo}",
                actor: $actor,
            );

            return $persediaan;
        });
    }

    public function releaseQuarantineStock(
        Persediaan $persediaan,
        float $qty,
        string $docType,
        int $docId,
        string $docNo,
        User $actor,
        ?string $keterangan = null,
    ): void {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah retur karantina harus lebih dari 0.');
        }

        DB::transaction(function () use ($persediaan, $qty, $docType, $docId, $docNo, $actor, $keterangan) {
            $locked = Persediaan::query()->whereKey($persediaan->id)->lockForUpdate()->firstOrFail();

            if ((float) $locked->stok_karantina < $qty || (float) $locked->stok_fisik < $qty) {
                throw new RuntimeException('Saldo stok karantina tidak mencukupi untuk retur.');
            }

            $beforeFisik = (float) $locked->stok_fisik;
            $beforeLayak = (float) $locked->stok_layak;
            $beforeKarantina = (float) $locked->stok_karantina;

            $locked->stok_fisik = $beforeFisik - $qty;
            $locked->stok_karantina = $beforeKarantina - $qty;
            $locked->save();

            $this->recordMutation(
                persediaan: $locked,
                jenis: JenisMutasiStok::KARANTINA_KELUAR,
                qty: $qty,
                beforeFisik: $beforeFisik,
                afterFisik: (float) $locked->stok_fisik,
                beforeLayak: $beforeLayak,
                afterLayak: $beforeLayak,
                beforeKarantina: $beforeKarantina,
                afterKarantina: (float) $locked->stok_karantina,
                docType: $docType,
                docId: $docId,
                docNo: $docNo,
                keterangan: $keterangan ?? "Retur karantina {$docNo}",
                actor: $actor,
            );
        });
    }

    /**
     * Mengeluarkan bahan baku layak untuk produksi (stok karantina tidak pernah dipakai).
     *
     * @return array<int, array{persediaan: Persediaan, qty: float}>
     */
    public function issueMaterial(
        BahanBaku $bahan,
        float $qty,
        string $docType,
        int $docId,
        string $docNo,
        User $actor,
    ): array {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah pengeluaran bahan harus lebih dari 0.');
        }

        return DB::transaction(function () use ($bahan, $qty, $docType, $docId, $docNo, $actor) {
            $item = $this->ensureItemForBahan($bahan);

            $rows = Persediaan::query()
                ->where('item_persediaan_id', $item->id)
                ->whereRaw('(stok_layak - stok_teralokasi) > 0')
                ->orderByDesc(DB::raw('stok_layak - stok_teralokasi'))
                ->lockForUpdate()
                ->get();

            $totalAvailable = $rows->sum(fn (Persediaan $p) => max(0.0, (float) $p->stok_layak - (float) $p->stok_teralokasi));
            if ($totalAvailable < $qty) {
                throw new RuntimeException(
                    "Stok tersedia bahan {$bahan->nama} tidak mencukupi (tersedia: {$totalAvailable}, diminta: {$qty})."
                );
            }

            $remaining = $qty;
            $issued = [];

            foreach ($rows as $locked) {
                if ($remaining <= 0) {
                    break;
                }

                $avail = max(0.0, (float) $locked->stok_layak - (float) $locked->stok_teralokasi);
                if ($avail <= 0) {
                    continue;
                }

                $take = min($remaining, $avail);
                $beforeFisik = (float) $locked->stok_fisik;
                $beforeLayak = (float) $locked->stok_layak;
                $beforeKarantina = (float) $locked->stok_karantina;

                $locked->stok_fisik = $beforeFisik - $take;
                $locked->stok_layak = $beforeLayak - $take;
                $locked->save();

                $this->recordMutation(
                    persediaan: $locked,
                    jenis: JenisMutasiStok::KELUAR,
                    qty: $take,
                    beforeFisik: $beforeFisik,
                    afterFisik: (float) $locked->stok_fisik,
                    beforeLayak: $beforeLayak,
                    afterLayak: (float) $locked->stok_layak,
                    beforeKarantina: $beforeKarantina,
                    afterKarantina: $beforeKarantina,
                    docType: $docType,
                    docId: $docId,
                    docNo: $docNo,
                    keterangan: "Penyerahan bahan produksi {$docNo}",
                    actor: $actor,
                );

                $issued[] = ['persediaan' => $locked, 'qty' => $take];
                $remaining -= $take;
            }

            return $issued;
        });
    }

    public function applyStockAdjustment(
        Persediaan $persediaan,
        float $selisih,
        string $docType,
        int $docId,
        string $docNo,
        User $actor,
        ?string $keterangan = null,
    ): void {
        if ($selisih == 0.0) {
            return;
        }

        DB::transaction(function () use ($persediaan, $selisih, $docType, $docId, $docNo, $actor, $keterangan) {
            $locked = Persediaan::query()->whereKey($persediaan->id)->lockForUpdate()->firstOrFail();

            $beforeFisik = (float) $locked->stok_fisik;
            $beforeLayak = (float) $locked->stok_layak;
            $beforeKarantina = (float) $locked->stok_karantina;

            $newFisik = $beforeFisik + $selisih;
            $newLayak = $beforeLayak + $selisih;

            if ($newFisik < 0 || $newLayak < (float) $locked->stok_teralokasi) {
                throw new RuntimeException('Penyesuaian menyebabkan stok negatif atau kurang dari stok teralokasi.');
            }

            $locked->stok_fisik = $newFisik;
            $locked->stok_layak = $newLayak;
            $locked->save();

            $this->recordMutation(
                persediaan: $locked,
                jenis: $selisih > 0 ? JenisMutasiStok::PENYESUAIAN_TAMBAH : JenisMutasiStok::PENYESUAIAN_KURANG,
                qty: abs($selisih),
                beforeFisik: $beforeFisik,
                afterFisik: $newFisik,
                beforeLayak: $beforeLayak,
                afterLayak: $newLayak,
                beforeKarantina: $beforeKarantina,
                afterKarantina: $beforeKarantina,
                docType: $docType,
                docId: $docId,
                docNo: $docNo,
                keterangan: $keterangan ?? "Penyesuaian stock opname {$docNo}",
                actor: $actor,
            );
        });
    }

    public function defaultQuarantineLocationId(): int
    {
        return LokasiPenyimpanan::where('is_active', true)->where('zona', 'karantina')->firstOrFail()->id;
    }

    public function defaultFinishedGoodsLocationId(bool $isCustom = false): int
    {
        if ($isCustom) {
            return LokasiPenyimpanan::where('is_active', true)->where('kode_lokasi', 'ZONA-CUSTOM')->value('id')
                ?? $this->defaultFinishedGoodsLocationId();
        }

        return LokasiPenyimpanan::where('is_active', true)->where('zona', 'barang_jadi')->firstOrFail()->id;
    }

    protected function recordMutation(
        Persediaan $persediaan,
        JenisMutasiStok $jenis,
        float $qty,
        float $beforeFisik,
        float $afterFisik,
        float $beforeLayak,
        float $afterLayak,
        float $beforeKarantina,
        float $afterKarantina,
        string $docType,
        int $docId,
        string $docNo,
        string $keterangan,
        User $actor,
    ): MutasiStok {
        return MutasiStok::create([
            'persediaan_id' => $persediaan->id,
            'item_persediaan_id' => $persediaan->item_persediaan_id,
            'lokasi_penyimpanan_id' => $persediaan->lokasi_penyimpanan_id,
            'jenis_mutasi' => $jenis,
            'kuantitas' => $qty,
            'saldo_fisik_sebelum' => $beforeFisik,
            'saldo_fisik_sesudah' => $afterFisik,
            'saldo_layak_sebelum' => $beforeLayak,
            'saldo_layak_sesudah' => $afterLayak,
            'saldo_karantina_sebelum' => $beforeKarantina,
            'saldo_karantina_sesudah' => $afterKarantina,
            'dokumen_sumber_type' => $docType,
            'dokumen_sumber_id' => $docId,
            'nomor_dokumen_sumber' => $docNo,
            'keterangan' => $keterangan,
            'dilakukan_oleh' => $actor->id,
            'created_at' => now(),
        ]);
    }

    private function validateAllocation(Penjualan $order, DetailPenjualan $detail, float $qty, string $jenis): void
    {
        $line = DetailPenjualan::lockForUpdate()->findOrFail($detail->id);
        $reserved = $line->alokasiStok()->where('status', '!=', 'dilepas')->sum('qty_dialokasikan');
        if ($line->penjualan_id !== $order->id || $order->jenis_penjualan !== $jenis || $reserved + $qty > $line->jumlah_pcs) {
            throw new RuntimeException('Sumber atau jumlah alokasi tidak sesuai pesanan.');
        }
    }
}
