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
            $proposal = $locked->revisiCustom->memengaruhi_produksi && ! $locked->revisiCustom->is_aktif;
            if ($proposal) {
                if (blank($catatan) || $decision === 'dikembalikan') {
                    throw new RuntimeException('Pilih setuju atau tolak dan catat alasan keputusan revisi.');
                }
                app(SalesService::class)->decideRevision($locked, $decision === 'disetujui', $actor);
            } elseif ($locked->detailPenjualan->revisiCustom()->where('memengaruhi_produksi', true)->whereNotNull('bukti_perubahan_path')->where('is_aktif', false)->whereIn('status', ['menunggu_persetujuan', 'disetujui'])->exists()) {
                throw new RuntimeException('Selesaikan usulan revisi sebelum memutuskan versi sebelumnya.');
            } elseif ($decision === 'disetujui' && ! $locked->revisiCustom?->desainSah()) {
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

            CrossDivisionAlert::dispatch([RoleCode::ADMIN_PENJUALAN], 'Keputusan Produksi', $locked->nomor_permintaan.' '.$decision.'. '.$catatan, route('penjualan.show', $penjualan), $locked->nomor_permintaan);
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
                $lockedPermintaan->detailPenjualan->revisiCustom()->where('memengaruhi_produksi', true)->whereNotNull('bukti_perubahan_path')->where('is_aktif', false)->whereIn('status', ['menunggu_persetujuan', 'disetujui'])->exists() ||
                $lockedPermintaan->detailPenjualan->permintaanProduksi()->whereHas('spkProduksi')->exists()) {
                throw new RuntimeException('Periksa pengesahan penjualan, acuan desain dan SPK yang sudah terbit.');
            }
            $specSummary = "{$revisi->jenis_produk} | {$revisi->panjang_cm}x{$revisi->lebar_cm}x{$revisi->tinggi_cm} cm | Bahan: {$revisi->spesifikasi_bahan} | Warna: ".($revisi->warna ?? '-').' | Cetak: '.($revisi->cetakan ?? 'Tanpa Cetak').' | Tali: '.($revisi->tali ?? '-').' | Finishing: '.($revisi->finishing ?? '-');

            $draft = ($data['aksi'] ?? 'terbit') === 'draf';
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
                'status' => $draft ? StatusSpk::DRAF : StatusSpk::BERJALAN,
                'diterbitkan_oleh' => $actor->id,
                'diterbitkan_at' => $draft ? null : now(),
            ]);

            $this->attachRouteStages($spk, $tahapIds, $data['rute'] ?? []);
            if ($draft) {
                AuditLogger::record('simpan_draf_spk', $actor, $spk, $spk->nomor_spk);

                return $spk->load('tahapan');
            }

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

            $draft = ($data['aksi'] ?? 'terbit') === 'draf';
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
                'status' => $draft ? StatusSpk::DRAF : StatusSpk::BERJALAN,
                'diterbitkan_oleh' => $actor->id,
                'diterbitkan_at' => $draft ? null : now(),
            ]);

            $this->attachRouteStages($spk, $tahapIds, $data['rute'] ?? []);
            if ($draft) {
                AuditLogger::record('simpan_draf_spk', $actor, $spk, $spk->nomor_spk);

                return $spk->load('tahapan');
            }

            StatusHistoryLogger::record($spk, $spk->nomor_spk, null, StatusSpk::BERJALAN->value, 'SPK RESTOCK diterbitkan untuk pengisian stok Ready Stock.', $actor);
            AuditLogger::record('terbitkan_spk_restock', $actor, $spk, $spk->nomor_spk);

            return $spk->load('tahapan');
        });
    }

    public function publishDraft(SpkProduksi $work, User $actor): void
    {
        abort_unless($actor->hasRole(RoleCode::KEPALA_PRODUKSI), 403);
        DB::transaction(function () use ($work, $actor): void {
            $work = SpkProduksi::lockForUpdate()->findOrFail($work->id);
            if ($work->status !== StatusSpk::DRAF || $work->diterbitkan_at || $work->jumlah_target < 1 ||
                ! $work->tahapan->contains('titik_qc_kode', 'qc_pra_packing') ||
                $work->tahapan->contains(fn (SpkTahap $stage): bool => ! $stage->tahapProduksi->is_active)) {
                throw new RuntimeException('Periksa status draf dan tahap produksi yang masih aktif.');
            }
            if ($work->jenis_spk === 'custom') {
                $source = $work->permintaanProduksi;
                $sale = $source->detailPenjualan->penjualan()->lockForUpdate()->firstOrFail();
                if ($source->status !== 'disetujui' || ! $source->revisiCustom->desainSah() || ! $sale->canIssueReceipt() || $work->jumlah_target !== $source->jumlah_target) {
                    throw new RuntimeException('Acuan produksi sudah berubah atau tidak sah.');
                }
                $source->detailPenjualan->update(['status_pemenuhan' => 'dalam_produksi']);
                StatusHistoryLogger::record($sale, $sale->nomor_penjualan, $sale->status->value, StatusPenjualan::DALAM_PRODUKSI->value, 'Terbit '.$work->nomor_spk, $actor);
                $sale->update(['status' => StatusPenjualan::DALAM_PRODUKSI]);
            } elseif (! $work->produk?->is_active || $work->produk->jenis_produk !== 'ready_stock') {
                throw new RuntimeException('Produk restock sudah tidak aktif.');
            }
            $work->update(['status' => StatusSpk::BERJALAN, 'diterbitkan_at' => now(), 'diterbitkan_oleh' => $actor->id]);
            StatusHistoryLogger::record($work, $work->nomor_spk, 'draf', 'berjalan', 'Draf SPK diterbitkan.', $actor);
            AuditLogger::record('terbitkan_draf_spk', $actor, $work, $work->nomor_spk);
        });
    }

    /**
     * Menetapkan rute tahapan SPK. QC Pra-Packing selalu wajib.
     *
     * @param  array<int, int>  $tahapIds
     */
    protected function attachRouteStages(SpkProduksi $spk, array $tahapIds, array $rute): void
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

        $stages = $stages->sortBy(fn ($stage) => $stage->is($praPacking) ? PHP_INT_MAX : (int) ($rute[$stage->id]['urutan'] ?? $stage->urutan_default));
        $order = 1;
        foreach ($stages as $stage) {
            $settings = $rute[$stage->id] ?? [];
            $skip = ! $stage->is($praPacking) && $stage->titik_qc_kode && ! empty($settings['tanpa_qc']);
            if ($skip && blank($settings['alasan'] ?? null)) {
                throw new RuntimeException('Catat alasan pengecualian QC untuk '.$stage->nama.'.');
            }
            SpkTahap::create([
                'spk_produksi_id' => $spk->id,
                'tahap_produksi_id' => $stage->id,
                'urutan' => $order++,
                'nama_tahap_snapshot' => $stage->nama,
                'titik_qc_kode' => $stage->titik_qc_kode,
                'standar_qc_snapshot' => $settings['standar'] ?? $stage->standar_qc_default,
                'jumlah_tenaga_kerja' => $settings['tenaga'] ?? null,
                'alasan_tanpa_qc' => $skip ? $settings['alasan'] : null,
                'wajib_qc' => $stage->titik_qc_kode !== null && ! $skip,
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
            if (count($operatorIds) !== 1) {
                throw new RuntimeException('Pilih satu penanggung jawab per tahap.');
            }
            $current = $tahap->penugasanOperator()->first();
            if ($current && ($tahap->progresProduksi()->exists() || blank($catatan))) {
                throw new RuntimeException('Perubahan penanggung jawab hanya sebelum pekerjaan dimulai. Cantumkan alasannya.');
            }
            app(SchedulingService::class)->checkOperators($tahap, $operatorIds, $tahap->jadwal_mulai, $tahap->jadwal_selesai);
            foreach (array_unique(array_filter($operatorIds)) as $operatorId) {
                PenugasanOperator::query()->updateOrCreate(
                    ['spk_tahap_id' => $tahap->id],
                    [
                        'operator_id' => (int) $operatorId,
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

            $locked->ensureQualityCleared();
            if ($locked->jumlah_selesai_baik < $locked->jumlah_target && blank($catatan)) {
                throw new RuntimeException('Catat alasan dan keputusan atas kekurangan hasil produksi.');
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
                $locked->pengajuanQc()->where('status', '!=', 'selesai')->exists()) {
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
