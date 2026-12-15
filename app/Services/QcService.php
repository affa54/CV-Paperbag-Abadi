<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\StatusQc;
use App\Enums\StatusSpk;
use App\Events\CrossDivisionAlert;
use App\Models\BatchProduksi;
use App\Models\HasilProduksi;
use App\Models\KategoriCacat;
use App\Models\PemeriksaanQc;
use App\Models\PengajuanQc;
use App\Models\Rework;
use App\Models\RusakPermanen;
use App\Models\SpkProduksi;
use App\Models\SpkTahap;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use App\Support\PrivateFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class QcService
{
    public function submitForQc(SpkTahap $tahap, int $qty, ?string $catatan, User $actor, ?Rework $rework = null): PengajuanQc
    {
        return DB::transaction(function () use ($tahap, $qty, $catatan, $actor, $rework) {
            if ($qty <= 0) {
                throw new RuntimeException('Jumlah yang diajukan ke QC harus lebih dari 0.');
            }

            /** @var SpkTahap $lockedTahap */
            $lockedTahap = SpkTahap::query()->with('spkProduksi')->whereKey($tahap->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->hasRole(RoleCode::OPERATOR_PRODUKSI) && $lockedTahap->penugasanOperator()->where('operator_id', $actor->id)->exists(), 403);
            $lockedTahap->spkProduksi->ensureOpen();
            if (! $lockedTahap->wajib_qc) {
                throw new RuntimeException('Tahap ini tidak memiliki titik pemeriksaan.');
            }

            if ($rework) {
                $lockedRework = Rework::query()->whereKey($rework->id)->lockForUpdate()->firstOrFail();
                if ($lockedRework->spk_tahap_id !== $lockedTahap->id) {
                    throw new RuntimeException('Rework tidak sesuai dengan tahapan SPK.');
                }
                if ($lockedRework->status !== 'siap_qc_ulang' || $lockedRework->ditugaskan_ke !== $actor->id ||
                    $qty + $lockedRework->pengajuanQcUlang()->sum('qty_diajukan') > $lockedRework->qty_diperbaiki) {
                    throw new RuntimeException('Jumlah pengajuan QC ulang melebihi jumlah yang telah diperbaiki.');
                }
                $batchId = $lockedRework->batch_produksi_id;
            } else {
                if ($lockedTahap->progresProduksi->sum('qty_selesai') > $lockedTahap->batasPekerjaan()) {
                    throw new RuntimeException('Hasil melebihi bahan yang diserahkan atau keluaran tahap sebelumnya.');
                }
                if ($qty > $lockedTahap->siapQc($actor)) {
                    throw new RuntimeException('Jumlah melebihi progres operator yang belum diajukan.');
                }
                $sudahDiajukanAwal = (int) PengajuanQc::query()
                    ->where('spk_tahap_id', $lockedTahap->id)
                    ->where('jenis_pengajuan', 'awal')
                    ->sum('qty_diajukan');

                if (($sudahDiajukanAwal + $qty) > $lockedTahap->target_qty) {
                    $sisa = max(0, $lockedTahap->target_qty - $sudahDiajukanAwal);
                    throw new RuntimeException("Jumlah pengajuan QC melebihi sisa target tahap (sisa dapat diajukan: {$sisa} pcs).");
                }

                $batch = BatchProduksi::create([
                    'kode_batch' => DocumentNumberGenerator::next('batch_produksi', 'kode_batch', 'BCH'),
                    'spk_produksi_id' => $lockedTahap->spk_produksi_id,
                    'spk_tahap_id' => $lockedTahap->id,
                    'operator_id' => $actor->id,
                    'qty_batch' => $qty,
                    'status' => 'diajukan_qc',
                ]);
                $batchId = $batch->id;
            }

            $pengajuan = PengajuanQc::create([
                'nomor_pengajuan_qc' => DocumentNumberGenerator::next('pengajuan_qc', 'nomor_pengajuan_qc', 'QCR'),
                'spk_produksi_id' => $lockedTahap->spk_produksi_id,
                'spk_tahap_id' => $lockedTahap->id,
                'batch_produksi_id' => $batchId,
                'rework_id' => $rework?->id,
                'jenis_pengajuan' => $rework ? 'ulang' : 'awal',
                'qty_diajukan' => $qty,
                'waktu_pengajuan' => now(),
                'catatan' => $catatan,
                'status' => StatusQc::MENUNGGU_QC,
                'diajukan_oleh' => $actor->id,
            ]);

            $lockedTahap->update(['status' => 'menunggu_qc']);
            $lockedTahap->spkProduksi->update(['status' => StatusSpk::PEMERIKSAAN_QC]);

            AuditLogger::record('ajukan_qc', $actor, $pengajuan, $pengajuan->nomor_pengajuan_qc, null, ['qty' => $qty, 'jenis' => $pengajuan->jenis_pengajuan]);

            CrossDivisionAlert::dispatch(
                [RoleCode::STAF_QC],
                'Antrean Pemeriksaan QC Baru',
                "Pengajuan {$pengajuan->nomor_pengajuan_qc} ({$lockedTahap->spkProduksi->nomor_spk} — {$lockedTahap->nama_tahap_snapshot}, {$qty} pcs) menunggu pemeriksaan.",
                route('qc.index'),
                $pengajuan->nomor_pengajuan_qc,
            );

            return $pengajuan;
        });
    }

    public function recordInspection(PengajuanQc $pengajuan, array $data, ?UploadedFile $foto, User $actor): PemeriksaanQc
    {
        return DB::transaction(function () use ($pengajuan, $data, $foto, $actor) {
            if (! $actor->hasRole(RoleCode::STAF_QC)) {
                throw new RuntimeException('Hanya Staf QC yang berwenang menetapkan hasil pemeriksaan QC.');
            }

            /** @var PengajuanQc $lockedPengajuan */
            $lockedPengajuan = PengajuanQc::query()
                ->with(['spkProduksi', 'spkTahap', 'rework'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPengajuan->status === StatusQc::SELESAI) {
                throw new RuntimeException('Pengajuan QC ini sudah selesai diperiksa seluruhnya.');
            }

            $qtyDiperiksa = (int) $data['qty_diperiksa'];
            $qtyLolos = (int) $data['qty_lolos'];
            $qtyGagal = (int) $data['qty_gagal'];
            if ($qtyDiperiksa <= 0 || $qtyLolos < 0 || $qtyGagal < 0) {
                throw new RuntimeException('Jumlah pemeriksaan harus positif dan hasil tidak boleh negatif.');
            }
            $spk = SpkProduksi::lockForUpdate()->findOrFail($lockedPengajuan->spk_produksi_id);
            $spk->ensureOpen();
            $stage = SpkTahap::lockForUpdate()->findOrFail($lockedPengajuan->spk_tahap_id);
            if ($qtyDiperiksa <= 0 || ($qtyLolos + $qtyGagal) !== $qtyDiperiksa) {
                throw new RuntimeException('Jumlah lolos ditambah jumlah gagal wajib sama dengan jumlah diperiksa.');
            }

            $sudahDiperiksa = (int) $lockedPengajuan->pemeriksaanQc()->sum('qty_diperiksa');
            $sisaPengajuan = $lockedPengajuan->qty_diajukan - $sudahDiperiksa;
            if ($qtyDiperiksa > $sisaPengajuan) {
                throw new RuntimeException("Jumlah diperiksa ({$qtyDiperiksa}) melebihi sisa antrean pengajuan ({$sisaPengajuan} pcs).");
            }
            if (isset($data['sisa_sebelum']) && (int) $data['sisa_sebelum'] !== $sisaPengajuan) {
                throw new RuntimeException('Pemeriksaan berubah, muat ulang sisa antrean.');
            }
            if ($stage->qty_lolos_qc + $qtyLolos > $stage->target_qty ||
                ($stage->titik_qc_kode === 'qc_pra_packing' && $spk->jumlah_selesai_baik + $spk->jumlah_rusak_permanen + $qtyLolos > $spk->jumlah_target)) {
                throw new RuntimeException('Hasil kumulatif melebihi target produksi.');
            }
            $hasil = match (true) {
                $qtyGagal === 0 => StatusQc::LOLOS_SEMUA,
                $qtyLolos === 0 => StatusQc::GAGAL_SEMUA,
                default => StatusQc::LOLOS_SEBAGIAN,
            };

            $fotoPath = $foto ? PrivateFile::store($foto, 'qc_foto') : null;

            $pemeriksaan = PemeriksaanQc::create([
                'nomor_pemeriksaan_qc' => DocumentNumberGenerator::next('pemeriksaan_qc', 'nomor_pemeriksaan_qc', 'QCI'),
                'pengajuan_qc_id' => $lockedPengajuan->id,
                'staf_qc_id' => $actor->id,
                'waktu_mulai' => $data['waktu_mulai'] ?? now(),
                'waktu_selesai' => now(),
                'qty_diperiksa' => $qtyDiperiksa,
                'qty_lolos' => $qtyLolos,
                'qty_gagal' => $qtyGagal,
                'hasil' => $hasil,
                'catatan' => $data['catatan'] ?? null,
                'lampiran_foto_path' => $fotoPath,
            ]);

            if ($qtyLolos > 0) {
                $lockedPengajuan->spkTahap->increment('qty_lolos_qc', $qtyLolos);
            }

            // Jika tahap adalah QC Pra-Packing, catat hasil baik sah ke tabel hasil_produksi.
            if ($qtyLolos > 0 && $lockedPengajuan->spkTahap->titik_qc_kode === 'qc_pra_packing') {
                HasilProduksi::create([
                    'spk_produksi_id' => $lockedPengajuan->spk_produksi_id,
                    'batch_produksi_id' => $lockedPengajuan->batch_produksi_id,
                    'pemeriksaan_qc_id' => $pemeriksaan->id,
                    'qty_hasil_baik' => $qtyLolos,
                    'qty_sudah_diserahkan' => 0,
                    'status' => 'siap_serah',
                ]);

                $lockedPengajuan->spkProduksi->increment('jumlah_selesai_baik', $qtyLolos);
            }

            if ($qtyGagal > 0) {
                $defects = $data['cacat'] ?? [[
                    'kategori_cacat_id' => $data['kategori_cacat_id'] ?? null,
                    'qty_cacat' => $qtyGagal,
                    'dugaan_penyebab' => $data['dugaan_penyebab'] ?? null,
                    'tindakan_disarankan' => $data['tindakan_disarankan'] ?? null,
                ]];
                if (collect($defects)->sum('qty_cacat') != $qtyGagal || blank($data['catatan'] ?? null) || blank($data['instruksi_perbaikan'] ?? null)) {
                    throw new RuntimeException('Isi catatan dan instruksi. Jumlah per kategori cacat harus sama dengan jumlah gagal.');
                }
                foreach ($defects as $defect) {
                    if ($defect['qty_cacat'] < 1 || blank($defect['dugaan_penyebab']) ||
                        ! in_array($defect['tindakan_disarankan'], ['rework', 'rusak_permanen'], true) ||
                        ! KategoriCacat::where('is_active', true)->whereKey($defect['kategori_cacat_id'])->exists()) {
                        throw new RuntimeException('Lengkapi kategori aktif, jumlah, penyebab dan tindakan untuk setiap cacat.');
                    }
                    $pemeriksaan->detailCacat()->create([
                        'kategori_cacat_id' => $defect['kategori_cacat_id'],
                        'qty_cacat' => $defect['qty_cacat'],
                        'dugaan_penyebab' => $defect['dugaan_penyebab'],
                        'tindakan_disarankan' => $defect['tindakan_disarankan'],
                        'catatan' => $data['catatan'],
                    ]);
                }

                Rework::create([
                    'nomor_rework' => DocumentNumberGenerator::next('rework', 'nomor_rework', 'RWK'),
                    'pemeriksaan_qc_id' => $pemeriksaan->id,
                    'spk_tahap_id' => $lockedPengajuan->spk_tahap_id,
                    'batch_produksi_id' => $lockedPengajuan->batch_produksi_id,
                    'qty_gagal_awal' => $qtyGagal,
                    'qty_diperbaiki' => 0,
                    'instruksi_perbaikan' => $data['instruksi_perbaikan'] ?? $data['dugaan_penyebab'] ?? 'Lakukan perbaikan sesuai standar QC.',
                    'ditugaskan_ke' => $lockedPengajuan->diajukan_oleh,
                    'status' => 'menunggu_perbaikan',
                ]);

                CrossDivisionAlert::dispatch(
                    [RoleCode::OPERATOR_PRODUKSI, RoleCode::KEPALA_PRODUKSI],
                    'Hasil QC Gagal / Perlu Rework',
                    "Pemeriksaan {$pemeriksaan->nomor_pemeriksaan_qc} menemukan {$qtyGagal} pcs gagal QC pada {$lockedPengajuan->spkProduksi->nomor_spk}.",
                    route('produksi.spk.show', $lockedPengajuan->spkProduksi),
                    $pemeriksaan->nomor_pemeriksaan_qc,
                );
            }

            if ($lockedPengajuan->rework && $sudahDiperiksa + $qtyDiperiksa === $lockedPengajuan->qty_diajukan) {
                $work = $lockedPengajuan->rework;
                $work->update(['status' => $work->sisaPerbaikan() > 0 ? 'menunggu_perbaikan' : (
                    $work->pengajuanQcUlang()->whereHas('pemeriksaanQc', fn ($q) => $q->where('qty_gagal', '>', 0))->exists()
                        ? 'diteruskan' : 'selesai_lolos'
                )]);
            }

            $totalDiperiksaSekarang = $sudahDiperiksa + $qtyDiperiksa;
            $lockedPengajuan->update([
                'status' => $totalDiperiksaSekarang >= $lockedPengajuan->qty_diajukan
                    ? StatusQc::SELESAI
                    : StatusQc::SEDANG_DIPERIKSA,
            ]);

            $tahap = $lockedPengajuan->spkTahap->fresh();
            if ($tahap->qty_lolos_qc >= $tahap->target_qty) {
                $tahap->update(['status' => 'selesai']);
            }

            AuditLogger::record('periksa_qc', $actor, $pemeriksaan, $pemeriksaan->nomor_pemeriksaan_qc, null, [
                'diperiksa' => $qtyDiperiksa,
                'lolos' => $qtyLolos,
                'gagal' => $qtyGagal,
            ]);

            return $pemeriksaan;
        });
    }

    public function submitPermanentDefect(PemeriksaanQc $pemeriksaan, array $data, ?UploadedFile $bukti, User $actor): RusakPermanen
    {
        return DB::transaction(function () use ($pemeriksaan, $data, $bukti, $actor) {
            abort_unless($actor->hasRole(RoleCode::STAF_QC), 403);
            $pemeriksaan = PemeriksaanQc::lockForUpdate()->findOrFail($pemeriksaan->id);
            $work = $pemeriksaan->rework()->lockForUpdate()->first();
            if (! $work || ! in_array($work->status, ['menunggu_perbaikan', 'sedang_diperbaiki'], true) ||
                $pemeriksaan->rusakPermanen()->where('status', 'menunggu_keputusan')->exists() || blank($data['alasan'] ?? null)) {
                throw new RuntimeException('Periksa alasan dan status tindak lanjut pemeriksaan.');
            }
            $qtyRusak = (int) $data['qty_rusak'];
            if ($qtyRusak <= 0 || $qtyRusak > $work->sisaPerbaikan()) {
                throw new RuntimeException('Jumlah rusak permanen harus valid dan tidak melebihi jumlah gagal QC.');
            }

            $buktiPath = $bukti ? PrivateFile::store($bukti, 'rusak_permanen') : null;

            $rusak = RusakPermanen::create([
                'nomor_rusak' => DocumentNumberGenerator::next('rusak_permanen', 'nomor_rusak', 'RSK'),
                'pemeriksaan_qc_id' => $pemeriksaan->id,
                'rework_id' => $work->id,
                'kategori_cacat_id' => $data['kategori_cacat_id'],
                'qty_rusak' => $qtyRusak,
                'alasan' => $data['alasan'],
                'bukti_foto_path' => $buktiPath,
                'status' => 'menunggu_keputusan',
                'diajukan_oleh' => $actor->id,
            ]);

            AuditLogger::record('ajukan_rusak_permanen', $actor, $rusak, $rusak->nomor_rusak);

            CrossDivisionAlert::dispatch(
                [RoleCode::KEPALA_PRODUKSI],
                'Pengajuan Keputusan Produk Rusak Permanen',
                "Pengajuan {$rusak->nomor_rusak} ({$qtyRusak} pcs) menunggu keputusan Kepala Produksi.",
                route('qc.rusak-permanen.index'),
                $rusak->nomor_rusak,
            );

            return $rusak;
        });
    }

    public function decidePermanentDefect(RusakPermanen $rusak, string $decision, ?string $catatan, User $actor): RusakPermanen
    {
        return DB::transaction(function () use ($rusak, $decision, $catatan, $actor) {
            if (! $actor->hasRole(RoleCode::KEPALA_PRODUKSI)) {
                throw new RuntimeException('Hanya Kepala Produksi yang berwenang memutuskan produk rusak permanen.');
            }

            $locked = RusakPermanen::query()->with('pemeriksaanQc.pengajuanQc.spkProduksi', 'rework')->whereKey($rusak->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'menunggu_keputusan') {
                throw new RuntimeException('Pengajuan rusak permanen ini sudah diputuskan.');
            }
            if (! in_array($decision, ['disetujui', 'ditolak'], true) || blank($catatan)) {
                throw new RuntimeException('Keputusan dan alasan wajib diisi.');
            }
            $locked->update([
                'status' => $decision,
                'diputuskan_oleh' => $actor->id,
                'diputuskan_at' => now(),
                'catatan_keputusan' => $catatan,
            ]);

            if ($decision === 'disetujui') {
                $spk = SpkProduksi::lockForUpdate()->findOrFail($locked->pemeriksaanQc->pengajuanQc->spk_produksi_id);
                $work = $locked->pemeriksaanQc->rework()->lockForUpdate()->firstOrFail();
                if ($spk->jumlah_selesai_baik + $spk->jumlah_rusak_permanen + $locked->qty_rusak > $spk->jumlah_target ||
                    $work->sisaPerbaikan() < 0) {
                    throw new RuntimeException('Jumlah rusak melebihi sisa hasil gagal.');
                }
                $spk->increment('jumlah_rusak_permanen', $locked->qty_rusak);
                if ($work->sisaPerbaikan() === 0) {
                    $work->update(['status' => 'rusak_permanen']);
                }
            }

            AuditLogger::record('keputusan_rusak_permanen', $actor, $locked, $locked->nomor_rusak, ['status' => 'menunggu_keputusan'], ['status' => $decision]);

            return $locked;
        });
    }
}
