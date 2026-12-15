<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Events\CrossDivisionAlert;
use App\Models\BahanBaku;
use App\Models\BomProduksi;
use App\Models\DetailBom;
use App\Models\DetailPermintaanBahan;
use App\Models\PermintaanBahan;
use App\Models\SpkProduksi;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BomService
{
    /**
     * Menetapkan versi baru BOM produksi (tidak langsung mengurangi stok).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function saveBom(SpkProduksi $spk, array $items, ?string $catatan, User $actor): BomProduksi
    {
        return DB::transaction(function () use ($spk, $items, $catatan, $actor) {
            $spk = SpkProduksi::lockForUpdate()->findOrFail($spk->id);
            $spk->ensureOpen();
            if ($spk->permintaanBahan()->exists()) {
                throw new RuntimeException('BOM sudah menjadi dasar permintaan bahan. Periksa sisa kebutuhan pada BOM aktif.');
            }
            if (! $items || collect($items)->duplicates('bahan_baku_id')->isNotEmpty()) {
                throw new RuntimeException('Isi BOM dengan bahan berbeda.');
            }
            $nextVer = ((int) $spk->bom()->max('versi')) + 1;
            $spk->bom()->update(['is_aktif' => false]);

            $bom = BomProduksi::create([
                'spk_produksi_id' => $spk->id,
                'versi' => $nextVer,
                'is_aktif' => true,
                'catatan' => $catatan,
                'ditetapkan_oleh' => $actor->id,
                'ditetapkan_at' => now(),
            ]);

            foreach ($items as $row) {
                $bahan = BahanBaku::query()->where('is_active', true)->findOrFail($row['bahan_baku_id']);
                $perUnit = (float) $row['kebutuhan_per_unit'];
                $toleransi = (float) ($row['toleransi_persen'] ?? 0);
                $targetUnit = (int) $spk->jumlah_target;
                $total = round(($perUnit * $targetUnit) * (1 + ($toleransi / 100)), 4);

                DetailBom::create([
                    'bom_produksi_id' => $bom->id,
                    'bahan_baku_id' => $bahan->id,
                    'satuan_id' => $bahan->satuan_id,
                    'kebutuhan_per_unit' => $perUnit,
                    'jumlah_target_unit' => $targetUnit,
                    'toleransi_persen' => $toleransi,
                    'kebutuhan_total' => $total,
                    'catatan' => $row['catatan'] ?? null,
                ]);
            }

            AuditLogger::record('tetapkan_bom', $actor, $spk, $spk->nomor_spk, null, ['bom_versi' => $nextVer]);

            return $bom->load('detailBom.bahanBaku');
        });
    }

    /**
     * Mengajukan permintaan bahan ke Gudang berdasarkan BOM aktif (tidak mengurangi stok).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createMaterialRequest(SpkProduksi $spk, array $items, string $tanggalDibutuhkan, ?string $catatan, User $actor): PermintaanBahan
    {
        return DB::transaction(function () use ($spk, $items, $tanggalDibutuhkan, $catatan, $actor) {
            $spk = SpkProduksi::lockForUpdate()->findOrFail($spk->id);
            $spk->ensureOpen();
            $bomAktif = $spk->bomAktif()->first();
            if (! $bomAktif) {
                throw new RuntimeException('Tetapkan Bill of Materials (BOM) terlebih dahulu sebelum mengajukan permintaan bahan.');
            }

            $permintaan = PermintaanBahan::create([
                'nomor_permintaan' => DocumentNumberGenerator::next('permintaan_bahan', 'nomor_permintaan', 'PMB'),
                'spk_produksi_id' => $spk->id,
                'bom_produksi_id' => $bomAktif->id,
                'tanggal_dibutuhkan' => $tanggalDibutuhkan,
                'status' => 'menunggu_gudang',
                'catatan' => $catatan,
                'diajukan_oleh' => $actor->id,
                'diajukan_at' => now(),
            ]);

            foreach ($items as $row) {
                $qtyDiminta = (float) $row['qty_diminta'];
                if ($qtyDiminta <= 0) {
                    continue;
                }

                $bahan = BahanBaku::query()->where('is_active', true)->findOrFail($row['bahan_baku_id']);
                $line = $bomAktif->detailBom()->where('bahan_baku_id', $bahan->id)->find($row['detail_bom_id'] ?? null);
                if (! $line || $qtyDiminta + DetailPermintaanBahan::where('detail_bom_id', $line->id)->sum('qty_diminta') > $line->kebutuhan_total) {
                    throw new RuntimeException('Permintaan tidak sesuai sisa kebutuhan BOM aktif.');
                }

                DetailPermintaanBahan::create([
                    'permintaan_bahan_id' => $permintaan->id,
                    'detail_bom_id' => $row['detail_bom_id'] ?? null,
                    'bahan_baku_id' => $bahan->id,
                    'satuan_id' => $bahan->satuan_id,
                    'qty_diminta' => $qtyDiminta,
                    'qty_diserahkan' => 0,
                    'status' => 'menunggu',
                ]);
            }

            if (! $permintaan->detailPermintaan()->exists()) {
                throw new RuntimeException('Pilih minimal satu bahan dengan jumlah positif.');
            }
            AuditLogger::record('ajukan_permintaan_bahan', $actor, $permintaan, $permintaan->nomor_permintaan);

            CrossDivisionAlert::dispatch(
                [RoleCode::PETUGAS_GUDANG, RoleCode::KEPALA_GUDANG],
                'Permintaan Bahan Produksi Baru',
                "Permintaan bahan {$permintaan->nomor_permintaan} untuk {$spk->nomor_spk} menunggu penyerahan Gudang.",
                route('gudang.penyerahan-bahan.index'),
                $permintaan->nomor_permintaan,
            );

            return $permintaan->load('detailPermintaan.bahanBaku');
        });
    }
}
