<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\StatusPenjualan;
use App\Enums\StatusSpk;
use App\Events\CrossDivisionAlert;
use App\Models\PenugasanOperator;
use App\Models\PermintaanProduksi;
use App\Models\Produk;
use App\Models\Rework;
use App\Models\RusakPermanen;
use App\Models\SpkProduksi;
use App\Models\SpkTahap;
use App\Models\TahapProduksi;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use App\Support\StatusHistoryLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SpkService
{
    public function validatePermintaanCustom(PermintaanProduksi $permintaan, string $decision, ?string $catatan, User $actor): PermintaanProduksi
    {
        return DB::transaction(function () use ($permintaan, $decision, $catatan, $actor) {
            $locked = PermintaanProduksi::query()->with('detailPenjualan.penjualan')->whereKey($permintaan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'menunggu_validasi') {
                throw new RuntimeException('Permintaan produksi ini sudah divalidasi sebelumnya.');
            }

            if (! in_array($decision, ['disetujui', 'dikembalikan', 'ditolak'], true)) {
                throw new RuntimeException('Keputusan validasi tidak valid.');
            }
            if ($decision !== 'disetujui' && blank($catatan)) {
                throw new RuntimeException('Berikan alasan pengembalian atau penolakan.');
            }
            if ($decision === 'disetujui' && ! $locked->revisiCustom?->desainSah()) {
                throw new RuntimeException('Desain dan bukti persetujuan wajib tersedia.');
            }
            $locked->update([
                'status' => $decision,
                'catatan_validasi' => $catatan,
                'divalidasi_oleh' => $actor->id,
                'divalidasi_at' => now(),
            ]);

            $penjualan = $locked->detailPenjualan->penjualan;
            if ($decision === 'dikembalikan') {
                $penjualan->update(['status' => StatusPenjualan::MENUNGGU_PERSETUJUAN_PELANGGAN, 'disahkan_at' => null, 'disahkan_oleh' => null]);
                StatusHistoryLogger::record($penjualan, $penjualan->nomor_penjualan, null, StatusPenjualan::MENUNGGU_PERSETUJUAN_PELANGGAN->value, "Produksi mengembalikan spesifikasi ke Penjualan: {$catatan}", $actor);
            }

            AuditLogger::record('validasi_permintaan_produksi', $actor, $locked, $locked->nomor_permintaan, ['status' => 'menunggu_validasi'], ['status' => $decision]);

            return $locked;
        });
    }

    /**
     * Menerbitkan SPK Custom berdasarkan PermintaanProduksi yang sudah disetujui Kepala Produksi.
     *
     * @param  array<int, int>  $tahapIds
     */
    public function issueSpkCustom(PermintaanProduksi $permintaan, array $data, array $tahapIds, User $actor): SpkProduksi
    {
        return DB::transaction(function () use ($permintaan, $data, $tahapIds, $actor) {
            $lockedPermintaan = PermintaanProduksi::query()
                ->with(['detailPenjualan.penjualan', 'revisiCustom', 'spkProduksi'])
                ->whereKey($permintaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPermintaan->status !== 'disetujui') {
                throw new RuntimeException('Permintaan produksi custom wajib divalidasi (disetujui) oleh Kepala Produksi sebelum menerbitkan SPK.');
            }

            if ($lockedPermintaan->spkProduksi) {
                throw new RuntimeException('SPK untuk permintaan produksi ini sudah pernah diterbitkan.');
            }

            $revisi = $lockedPermintaan->revisiCustom;
            $penjualan = $lockedPermintaan->detailPenjualan->penjualan;
            $penjualan = $penjualan->newQuery()->lockForUpdate()->findOrFail($penjualan->id);
            if (! $penjualan->canIssueReceipt() || ! $revisi?->desainSah() || $revisi->detail_penjualan_id !== $lockedPermintaan->detail_penjualan_id ||
                $lockedPermintaan->detailPenjualan->permintaanProduksi()->whereHas('spkProduksi')->exists()) {
                throw new RuntimeException('Periksa pengesahan penjualan, acuan desain dan SPK yang sudah terbit.');
            }
            $specSummary = "{$revisi->jenis_produk} | {$revisi->panjang_cm}x{$revisi->lebar_cm}x{$revisi->tinggi_cm} cm | Bahan: {$revisi->spesifikasi_bahan} | Warna: ".($revisi->warna ?? '-').' | Cetak: '.($revisi->cetakan ?? 'Tanpa Cetak').' | Tali: '.($revisi->tali ?? '-').' | Finishing: '.($revisi->finishing ?? '-');

            $spk = SpkProduksi::create([
                'nomor_spk' => DocumentNumberGenerator::next('spk_produksi', 'nomor_spk', 'SPK'),
                'jenis_spk' => 'custom',
                'permintaan_produksi_id' => $lockedPermintaan->id,
                'produk_id' => $lockedPermintaan->detailPenjualan->produk_id,
                'nama_produk_snapshot' => $revisi->jenis_produk,
                'spesifikasi_snapshot' => $specSummary,
                'jumlah_target' => $lockedPermintaan->jumlah_target,
                'prioritas' => $data['prioritas'] ?? 'normal',
                'tanggal_target_selesai' => $data['tanggal_target_selesai'],
                'instruksi_kerja' => $data['instruksi_kerja'] ?? $revisi->catatan_khusus,
                'status' => StatusSpk::BERJALAN,
                'diterbitkan_oleh' => $actor->id,
                'diterbitkan_at' => now(),
            ]);

            $this->attachRouteStages($spk, $tahapIds);

            $lockedPermintaan->detailPenjualan->update(['status_pemenuhan' => 'dalam_produksi']);
            $penjualan->update(['status' => StatusPenjualan::DALAM_PRODUKSI]);

            StatusHistoryLogger::record($penjualan, $penjualan->nomor_penjualan, null, StatusPenjualan::DALAM_PRODUKSI->value, "SPK {$spk->nomor_spk} diterbitkan oleh Kepala Produksi.", $actor);
            StatusHistoryLogger::record($spk, $spk->nomor_spk, null, StatusSpk::BERJALAN->value, 'SPK Custom diterbitkan.', $actor);
            AuditLogger::record('terbitkan_spk_custom', $actor, $spk, $spk->nomor_spk);

            return $spk->load('tahapan');
        });
    }

    /**
     * Menerbitkan SPK RESTOCK tanpa transaksi pelanggan.
     *
     * @param  array<int, int>  $tahapIds
     */
    public function issueSpkRestock(Produk $produk, array $data, array $tahapIds, User $actor): SpkProduksi
    {
        return DB::transaction(function () use ($produk, $data, $tahapIds, $actor) {
            if (! $produk->is_active || $produk->jenis_produk !== 'ready_stock' || $data['jumlah_target'] < 1) {
                throw new RuntimeException('Restock memerlukan produk Ready Stock aktif dan target positif.');
            }
            $specSummary = "{$produk->nama} ({$produk->kode_produk}) | {$produk->ukuran_teks} | Bahan: {$produk->bahan_utama} {$produk->gramatur} | Tali: ".($produk->jenis_tali_default ?? '-').' | Finishing: '.($produk->finishing_default ?? '-');

            $spk = SpkProduksi::create([
                'nomor_spk' => DocumentNumberGenerator::next('spk_produksi', 'nomor_spk', 'SPK'),
                'jenis_spk' => 'restock',
                'permintaan_produksi_id' => null,
                'produk_id' => $produk->id,
                'nama_produk_snapshot' => $produk->nama,
                'spesifikasi_snapshot' => $specSummary,
                'jumlah_target' => (int) $data['jumlah_target'],
                'prioritas' => $data['prioritas'] ?? 'normal',
                'tanggal_target_selesai' => $data['tanggal_target_selesai'],
                'instruksi_kerja' => $data['instruksi_kerja'] ?? null,
                'status' => StatusSpk::BERJALAN,
                'diterbitkan_oleh' => $actor->id,
                'diterbitkan_at' => now(),
            ]);

            $this->attachRouteStages($spk, $tahapIds);

            StatusHistoryLogger::record($spk, $spk->nomor_spk, null, StatusSpk::BERJALAN->value, 'SPK RESTOCK diterbitkan untuk pengisian stok Ready Stock.', $actor);
            AuditLogger::record('terbitkan_spk_restock', $actor, $spk, $spk->nomor_spk);

            return $spk->load('tahapan');
        });
    }

    /**
     * Menetapkan rute tahapan SPK. QC Pra-Packing selalu wajib.
     *
     * @param  array<int, int>  $tahapIds
     */
    protected function attachRouteStages(SpkProduksi $spk, array $tahapIds): void
    {
        $praPacking = TahapProduksi::where('is_active', true)->where('titik_qc_kode', 'qc_pra_packing')->firstOrFail();
        $ids = collect($tahapIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();

        if ($praPacking && ! $ids->contains($praPacking->id)) {
            $ids->push($praPacking->id);
        }

        $stages = TahapProduksi::query()
            ->where('is_active', true)
            ->whereIn('id', $ids->all())
            ->orderBy('urutan_default')
            ->get();

        if ($stages->count() !== $ids->count()) {
            throw new RuntimeException('Rute memuat tahap yang tidak aktif.');
        }

        $order = 1;
        foreach ($stages as $stage) {
            SpkTahap::create([
                'spk_produksi_id' => $spk->id,
                'tahap_produksi_id' => $stage->id,
                'urutan' => $order++,
                'nama_tahap_snapshot' => $stage->nama,
                'titik_qc_kode' => $stage->titik_qc_kode,
                'standar_qc_snapshot' => $stage->standar_qc_default,
                'wajib_qc' => $stage->titik_qc_kode !== null,
                'target_qty' => $spk->jumlah_target,
                'qty_lolos_qc' => 0,
                'status' => 'menunggu',
            ]);
        }
    }

    /**
     * @param  array<int, int>  $operatorIds
     */
    public function assignOperators(SpkTahap $tahap, array $operatorIds, ?string $catatan, User $actor): void
    {
        DB::transaction(function () use ($tahap, $operatorIds, $catatan, $actor) {
            $tahap = SpkTahap::lockForUpdate()->findOrFail($tahap->id);
            $tahap->spkProduksi->ensureOpen();
            app(SchedulingService::class)->checkOperators($tahap, $operatorIds, $tahap->jadwal_mulai, $tahap->jadwal_selesai);
            foreach (array_unique(array_filter($operatorIds)) as $operatorId) {
                PenugasanOperator::query()->updateOrCreate(
                    ['spk_tahap_id' => $tahap->id, 'operator_id' => (int) $operatorId],
                    [
                        'catatan_tugas' => $catatan,
                        'status' => 'ditugaskan',
                        'ditugaskan_oleh' => $actor->id,
                        'ditugaskan_at' => now(),
                    ]
                );
            }

            AuditLogger::record('tugaskan_operator', $actor, $tahap->spkProduksi, $tahap->spkProduksi->nomor_spk);

            CrossDivisionAlert::dispatch(
                [RoleCode::OPERATOR_PRODUKSI],
                'Penugasan Produksi Baru',
                "Anda ditugaskan pada {$tahap->spkProduksi->nomor_spk} tahap {$tahap->nama_tahap_snapshot}.",
                route('dashboard.operator'),
                $tahap->spkProduksi->nomor_spk,
            );
        });
    }

    public function closeSpk(SpkProduksi $spk, ?string $catatan, User $actor): SpkProduksi
    {
        return DB::transaction(function () use ($spk, $catatan, $actor) {
            $locked = SpkProduksi::query()
                ->with(['tahapan', 'hasilProduksi', 'serahTerimaProduksi'])
                ->whereKey($spk->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === StatusSpk::DITUTUP) {
                throw new RuntimeException('SPK sudah ditutup sebelumnya.');
            }

            $praPacking = $locked->tahapan->firstWhere('titik_qc_kode', 'qc_pra_packing');
            if (! $praPacking || $praPacking->qty_lolos_qc <= 0) {
                throw new RuntimeException('SPK tidak dapat ditutup sebelum ada hasil lolos QC Pra-Packing.');
            }

            $reworkTerbuka = Rework::query()
                ->whereIn('spk_tahap_id', $locked->tahapan->pluck('id'))
                ->whereNotIn('status', ['selesai_lolos', 'rusak_permanen', 'diteruskan'])
                ->exists();

            if ($reworkTerbuka) {
                throw new RuntimeException('Masih terdapat rework yang belum diselesaikan pada SPK ini.');
            }

            $rusakPending = RusakPermanen::query()
                ->whereHas('pemeriksaanQc.pengajuanQc', fn ($q) => $q->where('spk_produksi_id', $locked->id))
                ->where('status', 'menunggu_keputusan')
                ->exists();

            if ($rusakPending) {
                throw new RuntimeException('Masih terdapat pengajuan produk rusak permanen yang menunggu keputusan.');
            }

            $sisaBelumDiserahkan = $locked->hasilProduksi->sum(fn ($h) => max(0, $h->qty_hasil_baik - $h->qty_sudah_diserahkan));
            if ($sisaBelumDiserahkan > 0) {
                throw new RuntimeException("Masih ada {$sisaBelumDiserahkan} pcs hasil baik yang belum diserahkan ke Gudang.");
            }

            $serahTerimaMenunggu = $locked->serahTerimaProduksi->where('status', 'menunggu_gudang')->isNotEmpty();
            if ($serahTerimaMenunggu) {
                throw new RuntimeException('Masih terdapat dokumen serah terima yang belum dikonfirmasi penerimaannya oleh Gudang.');
            }
            if ($locked->jumlah_selesai_baik + $locked->jumlah_rusak_permanen !== $locked->jumlah_target ||
                $locked->pengajuanQc()->where('status','!=','selesai')->exists()) {
                throw new RuntimeException('Seluruh target harus direkonsiliasi dan antrean QC diselesaikan.');
            }
            $locked->update([
                'status' => StatusSpk::DITUTUP,
                'ditutup_oleh' => $actor->id,
                'ditutup_at' => now(),
                'catatan_penutupan' => $catatan,
            ]);

            StatusHistoryLogger::record($locked, $locked->nomor_spk, null, StatusSpk::DITUTUP->value, 'SPK ditutup oleh Kepala Produksi.', $actor);
            AuditLogger::record('tutup_spk', $actor, $locked, $locked->nomor_spk);

            return $locked;
        });
    }
}
