<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\StatusSpk;
use App\Events\CrossDivisionAlert;
use App\Models\DetailPengembalianBahan;
use App\Models\DetailPenyerahanBahan;
use App\Models\DetailSerahTerimaProduksi;
use App\Models\HasilProduksi;
use App\Models\PengembalianBahan;
use App\Models\Rework;
use App\Models\RusakPermanen;
use App\Models\SerahTerimaProduksi;
use App\Models\SpkProduksi;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HandoverService
{
    public function submitHandover(SpkProduksi $spk, ?string $catatan, User $actor): SerahTerimaProduksi
    {
        return DB::transaction(function () use ($spk, $catatan, $actor) {
            /** @var SpkProduksi $lockedSpk */
            $lockedSpk = SpkProduksi::query()
                ->with(['tahapan', 'hasilProduksi'])
                ->whereKey($spk->id)
                ->lockForUpdate()
                ->firstOrFail();

            $praPacking = $lockedSpk->tahapan->firstWhere('titik_qc_kode', 'qc_pra_packing');
            if (! $praPacking || $praPacking->qty_lolos_qc <= 0) {
                throw new RuntimeException('Produk wajib lolos QC Pra-Packing sebelum diserahkan ke Gudang.');
            }
            abort_unless($actor->hasRole(\App\Enums\RoleCode::KEPALA_PRODUKSI) || $praPacking->penugasanOperator()->where('operator_id', $actor->id)->exists(), 403);
            $lockedSpk->ensureOpen();
            if ($lockedSpk->pengajuanQc()->where('status', '!=', 'selesai')->exists()) {
                throw new RuntimeException('Masih ada antrean QC yang belum selesai.');
            }
            $tahapIds = $lockedSpk->tahapan->pluck('id');
            $reworkBelumSelesai = Rework::query()
                ->whereIn('spk_tahap_id', $tahapIds)
                ->whereNotIn('status', ['selesai_lolos', 'rusak_permanen', 'diteruskan'])
                ->exists();

            if ($reworkBelumSelesai) {
                throw new RuntimeException('Masih terdapat hasil gagal QC / rework yang belum selesai ditindaklanjuti.');
            }

            $rusakPending = RusakPermanen::query()
                ->whereHas('pemeriksaanQc.pengajuanQc', fn ($q) => $q->where('spk_produksi_id', $lockedSpk->id))
                ->where('status', 'menunggu_keputusan')
                ->exists();

            if ($rusakPending) {
                throw new RuntimeException('Masih terdapat pengajuan rusak permanen yang belum diputuskan.');
            }

            $availableResults = HasilProduksi::query()
                ->where('spk_produksi_id', $lockedSpk->id)
                ->whereRaw('qty_hasil_baik > qty_sudah_diserahkan')
                ->lockForUpdate()
                ->get();

            if ($availableResults->isEmpty()) {
                throw new RuntimeException('Tidak ada hasil produksi baik baru yang belum diajukan serah terima.');
            }

            $serahTerima = SerahTerimaProduksi::create([
                'nomor_serah_terima' => DocumentNumberGenerator::next('serah_terima_produksi', 'nomor_serah_terima', 'STP'),
                'spk_produksi_id' => $lockedSpk->id,
                'tanggal_pengajuan' => now(),
                'status' => 'menunggu_gudang',
                'catatan_produksi' => $catatan,
                'diajukan_oleh' => $actor->id,
            ]);

            foreach ($availableResults as $hasil) {
                $qtyTersisa = $hasil->qty_hasil_baik - $hasil->qty_sudah_diserahkan;
                if ($qtyTersisa <= 0) {
                    continue;
                }

                DetailSerahTerimaProduksi::create([
                    'serah_terima_produksi_id' => $serahTerima->id,
                    'hasil_produksi_id' => $hasil->id,
                    'qty_diajukan' => $qtyTersisa,
                ]);

                // Kunci jumlah sudah diajukan/diserahkan agar barang yang sama tidak pernah diajukan berulang.
                $hasil->update([
                    'qty_sudah_diserahkan' => $hasil->qty_hasil_baik,
                    'status' => 'menunggu_penerimaan_gudang',
                ]);
            }

            $lockedSpk->update(['status' => StatusSpk::MENUNGGU_SERAH_TERIMA]);

            AuditLogger::record('ajukan_serah_terima_produksi', $actor, $serahTerima, $serahTerima->nomor_serah_terima);

            CrossDivisionAlert::dispatch(
                [RoleCode::PETUGAS_GUDANG, RoleCode::KEPALA_GUDANG],
                'Serah Terima Hasil Produksi Baru',
                "Hasil produksi {$serahTerima->nomor_serah_terima} dari {$lockedSpk->nomor_spk} menunggu penerimaan Gudang.",
                route('gudang.penerimaan-hasil.index'),
                $serahTerima->nomor_serah_terima,
            );

            return $serahTerima->load('detailSerahTerima');
        });
    }

    /**
     * Pengajuan pengembalian sisa bahan produksi mengacu pada riwayat penyerahan bahan.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function requestMaterialReturn(SpkProduksi $spk, array $items, ?string $catatan, User $actor): PengembalianBahan
    {
        return DB::transaction(function () use ($spk, $items, $catatan, $actor) {
            abort_unless($actor->hasRole(\App\Enums\RoleCode::KEPALA_PRODUKSI) || $spk->ditugaskanKe($actor), 403);
            $pengembalian = PengembalianBahan::create([
                'nomor_pengembalian' => DocumentNumberGenerator::next('pengembalian_bahan', 'nomor_pengembalian', 'KMB'),
                'spk_produksi_id' => $spk->id,
                'status' => 'menunggu_konfirmasi',
                'catatan_pengajuan' => $catatan,
                'diajukan_oleh' => $actor->id,
            ]);

            $adaItem = false;
            foreach ($items as $row) {
                $qty = (float) ($row['qty_diajukan'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $detailSerah = DetailPenyerahanBahan::query()
                    ->with('persediaan.itemPersediaan')
                    ->whereHas('penyerahanBahan.permintaanBahan', fn ($q) => $q->where('spk_produksi_id', $spk->id))
                    ->lockForUpdate()
                    ->findOrFail($row['detail_penyerahan_bahan_id']);

                $returned = DetailPengembalianBahan::where('detail_penyerahan_bahan_id', $detailSerah->id)->sum('qty_diajukan');
                if (round($qty + $returned, 4) > (float) $detailSerah->qty_diserahkan) {
                    throw new RuntimeException('Jumlah pengembalian melebihi jumlah bahan yang pernah diserahkan.');
                }

                DetailPengembalianBahan::create([
                    'pengembalian_bahan_id' => $pengembalian->id,
                    'detail_penyerahan_bahan_id' => $detailSerah->id,
                    'bahan_baku_id' => $detailSerah->persediaan->itemPersediaan->bahan_baku_id,
                    'qty_diajukan' => $qty,
                ]);
                $adaItem = true;
            }

            if (! $adaItem) {
                throw new RuntimeException('Masukkan minimal satu jumlah bahan sisa yang akan dikembalikan.');
            }

            AuditLogger::record('ajukan_pengembalian_bahan', $actor, $pengembalian, $pengembalian->nomor_pengembalian);

            CrossDivisionAlert::dispatch(
                [RoleCode::PETUGAS_GUDANG],
                'Pengajuan Pengembalian Sisa Bahan',
                "Pengembalian bahan {$pengembalian->nomor_pengembalian} dari {$spk->nomor_spk} menunggu pemeriksaan Gudang.",
                route('gudang.pengembalian-bahan.index'),
                $pengembalian->nomor_pengembalian,
            );

            return $pengembalian->load('detailPengembalian');
        });
    }
}
