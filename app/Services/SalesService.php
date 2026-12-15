<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Enums\StatusPenjualan;
use App\Events\CrossDivisionAlert;
use App\Models\DesainCustom;
use App\Models\DetailBiayaCustom;
use App\Models\DetailPenjualan;
use App\Models\DetailPenyiapan;
use App\Models\Pelanggan;
use App\Models\PembatalanPenjualan;
use App\Models\Pembayaran;
use App\Models\PenawaranHarga;
use App\Models\PengeluaranBarang;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use App\Models\PenyiapanBarang;
use App\Models\PermintaanProduksi;
use App\Models\PersetujuanPelanggan;
use App\Models\Produk;
use App\Models\RevisiCustom;
use App\Models\Satuan;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use App\Support\PrivateFile;
use App\Support\StatusHistoryLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesService
{
    public function __construct(
        protected StockService $stockService,
        protected PricingService $pricingService,
    ) {}

    /** @return array{kontak_snapshot: array, tujuan_snapshot: ?array, alamat_pelanggan_id: ?int} */
    private function deliveryAddress(array $data): array
    {
        $customer = Pelanggan::where('is_active', true)->lockForUpdate()->findOrFail($data['pelanggan_id']);
        $snapshot = ['kontak_snapshot' => $customer->only(['nama', 'no_telepon']), 'tujuan_snapshot' => null, 'alamat_pelanggan_id' => null];
        if ($data['metode_penyerahan'] !== 'dikirim') {
            return $snapshot;
        }

        $saved = null;
        if (isset($data['alamat_pelanggan_id'])) {
            $saved = $customer->alamat()->find($data['alamat_pelanggan_id']);
            if (! $saved) {
                throw new RuntimeException('Alamat bukan milik pelanggan yang dipilih.');
            }
        }

        $address = trim($data['alamat_pengiriman'] ?? '');
        if ($saved && $address === '') {
            $address = $saved->tujuan();
        }
        $recipient = $data['nama_penerima'] ?? $saved?->nama_penerima ?? $customer->nama;
        $phone = $data['telepon_penerima'] ?? $saved?->no_telepon ?? $customer->no_telepon;
        if ($saved && in_array($address, ['', $saved->tujuan(), $saved->alamat_lengkap], true) && $saved->nama_penerima === $recipient && $saved->no_telepon === $phone) {
            $snapshot['alamat_pelanggan_id'] = $saved->id;
            $snapshot['tujuan_snapshot'] = $saved->only(['nama_penerima', 'no_telepon', 'alamat_lengkap', 'kota', 'kode_pos']);
        } elseif ($address !== '') {
            $snapshot['tujuan_snapshot'] = ['alamat_lengkap' => $address, 'nama_penerima' => $recipient, 'no_telepon' => $phone];
            if ($data['simpan_alamat'] ?? true) {
                $snapshot['alamat_pelanggan_id'] = $customer->alamat()->firstOrCreate($snapshot['tujuan_snapshot'], [
                    'label_alamat' => 'Pengiriman',
                    'is_default' => false,
                ])->id;
            }
        }

        return $snapshot;
    }

    /**
     * Menyimpan pesanan Ready Stock dan mengesahkannya bila diminta.
     */
    public function createReadyStock(array $data, bool $sahkan, User $actor, ?Penjualan $draft = null): Penjualan
    {
        return DB::transaction(function () use ($data, $sahkan, $actor, $draft) {
            $penjualan = $draft ? Penjualan::query()->lockForUpdate()->findOrFail($draft->id) : new Penjualan;
            if ($draft && (! $penjualan->canEditReadyDraft() || $penjualan->readyDraftVersion() !== ($data['versi_draf'] ?? null))) {
                throw new RuntimeException('Draf berubah atau sudah diproses. Muat ulang rincian pesanan.');
            }

            $destination = $this->deliveryAddress($data);
            $before = $draft ? ['total' => $penjualan->total_harga, 'items' => $penjualan->detailPenjualan->map->only(['produk_id', 'jumlah_pcs'])->all()] : null;
            $penjualan->fill([
                'nomor_penjualan' => $penjualan->nomor_penjualan ?? DocumentNumberGenerator::next('penjualan', 'nomor_penjualan', 'PJL'),
                'pelanggan_id' => $data['pelanggan_id'],
                ...$destination,
                'jenis_penjualan' => 'ready_stock',
                'sumber_pelayanan' => $data['sumber_pelayanan'],
                'metode_penyerahan' => $data['metode_penyerahan'],
                'tanggal_transaksi' => $data['tanggal_transaksi'] ?? now()->toDateString(),
                'tanggal_diminta' => $data['jadwal_pengiriman'] ?? null,
                'jadwal_pengiriman' => null,
                'form_id' => $draft ? $penjualan->form_id : ($data['form_id'] ?? null),
                'status' => StatusPenjualan::DRAF,
                'subtotal' => 0,
                'biaya_tambahan' => (float) ($data['biaya_tambahan'] ?? 0),
                'diskon' => (float) ($data['diskon'] ?? 0),
                'total_harga' => 0,
                'catatan' => $data['catatan'] ?? null,
                'dibuat_oleh' => $penjualan->dibuat_oleh ?? $actor->id,
            ])->save();
            if ($draft) {
                $penjualan->detailPenjualan()->delete();
                $penjualan->unsetRelation('detailPenjualan');
            }

            $subtotal = 0.0;
            foreach ($data['items'] as $row) {
                $produk = Produk::query()->where('is_active', true)->where('jenis_produk', 'ready_stock')->findOrFail($row['produk_id']);
                $qty = (int) $row['jumlah_pcs'];
                $hargaRule = $this->pricingService->resolveReadyStockPrice($produk->id, $qty);
                $lineSubtotal = (float) $hargaRule->harga_satuan * $qty;
                $subtotal += $lineSubtotal;

                DetailPenjualan::create([
                    'penjualan_id' => $penjualan->id,
                    'produk_id' => $produk->id,
                    'harga_produk_id' => $hargaRule->id,
                    'nama_item_snapshot' => $produk->nama,
                    'ukuran_snapshot' => $produk->ukuran_teks,
                    'bahan_snapshot' => trim($produk->bahan_utama.' '.($produk->gramatur ?? '')),
                    'jumlah_pcs' => $qty,
                    'harga_satuan_snapshot' => $hargaRule->harga_satuan,
                    'subtotal' => $lineSubtotal,
                    'status_pemenuhan' => 'menunggu',
                ]);
            }

            $total = max(0.0, $subtotal + (float) $penjualan->biaya_tambahan - (float) $penjualan->diskon);
            $penjualan->update([
                'subtotal' => $subtotal,
                'total_harga' => $total,
            ]);

            if (! $draft) {
                StatusHistoryLogger::record($penjualan, $penjualan->nomor_penjualan, null, StatusPenjualan::DRAF->value, 'Transaksi Ready Stock dibuat sebagai draf.', $actor);
            }
            AuditLogger::record($draft ? 'update_penjualan_ready_stock' : 'create_penjualan_ready_stock', $actor, $penjualan, $penjualan->nomor_penjualan, $before, ['total' => $total]);

            if ($sahkan) {
                return $this->sahkanReadyStock($penjualan, $actor);
            }

            return $penjualan;
        });
    }

    /**
     * Mengesahkan penjualan Ready Stock: alokasi stok (tanpa kurangi stok fisik) & buat instruksi Gudang.
     */
    public function sahkanReadyStock(Penjualan $penjualan, User $actor): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $actor) {
            /** @var Penjualan $locked */
            $locked = Penjualan::query()->with('detailPenjualan.produk')->whereKey($penjualan->id)->lockForUpdate()->firstOrFail();

            if ($locked->jenis_penjualan !== 'ready_stock') {
                throw new RuntimeException('Pengesahan ini hanya berlaku untuk penjualan Ready Stock.');
            }

            if ($locked->status !== StatusPenjualan::DRAF) {
                throw new RuntimeException('Transaksi sudah disahkan atau tidak berstatus draf.');
            }

            if ($locked->detailPenjualan->isEmpty()) {
                throw new RuntimeException('Transaksi tidak memiliki item produk.');
            }
            PaymentTerms::enforce($locked);
            foreach ($locked->detailPenjualan as $detail) {
                if (! $detail->produk?->is_active || $detail->produk->jenis_produk !== 'ready_stock' ||
                    $this->pricingService->resolveReadyStockPrice($detail->produk_id, $detail->jumlah_pcs)->id !== $detail->harga_produk_id) {
                    throw new RuntimeException('Produk atau harga draf berubah. Periksa kembali produk dan harga pada draf.');
                }
                $this->stockService->allocateReadyStock($locked, $detail, $detail->jumlah_pcs, $actor);
                $detail->update([
                    'status_pemenuhan' => 'dialokasikan']);
            }

            $locked->load('alokasiStok');

            $penyiapan = PenyiapanBarang::create([
                'nomor_penyiapan' => DocumentNumberGenerator::next('penyiapan_barang', 'nomor_penyiapan', 'PNY'),
                'penjualan_id' => $locked->id,
                'status' => 'menunggu_picking',
            ]);

            foreach ($locked->alokasiStok as $alokasi) {
                DetailPenyiapan::create([
                    'penyiapan_barang_id' => $penyiapan->id,
                    'detail_penjualan_id' => $alokasi->detail_penjualan_id,
                    'alokasi_stok_id' => $alokasi->id,
                    'persediaan_id' => $alokasi->persediaan_id,
                    'qty_diperlukan' => (int) $alokasi->qty_dialokasikan,
                ]);
            }

            Pengiriman::create([
                'nomor_pengiriman' => DocumentNumberGenerator::next('pengiriman', 'nomor_pengiriman', 'KRM'),
                'penjualan_id' => $locked->id,
                'metode_penyerahan' => $locked->metode_penyerahan,
                'status' => 'menunggu_pengeluaran',
                'dicatat_oleh' => $actor->id,
            ]);

            $locked->update([
                'status' => StatusPenjualan::DIPROSES_GUDANG,
                'disahkan_oleh' => $actor->id,
                'disahkan_at' => now(),
            ]);

            StatusHistoryLogger::record(
                $locked,
                $locked->nomor_penjualan,
                StatusPenjualan::DRAF->value,
                StatusPenjualan::DIPROSES_GUDANG->value,
                "Penjualan disahkan. Stok dialokasikan dan instruksi penyiapan {$penyiapan->nomor_penyiapan} dikirim ke Gudang.",
                $actor,
            );

            AuditLogger::record('sahkan_penjualan_ready_stock', $actor, $locked, $locked->nomor_penjualan, ['status' => 'draf'], ['status' => 'diproses_gudang']);

            CrossDivisionAlert::dispatch(
                [RoleCode::PETUGAS_GUDANG, RoleCode::KEPALA_GUDANG],
                'Instruksi Penyiapan Barang Baru',
                "Penjualan {$locked->nomor_penjualan} telah disahkan dan membutuhkan picking & packing ({$penyiapan->nomor_penyiapan}).",
                route('gudang.penyiapan.index'),
                $penyiapan->nomor_penyiapan,
            );

            return $locked->fresh(['detailPenjualan', 'alokasiStok', 'penyiapanBarang']);
        });
    }

    /**
     * Membuat transaksi Penjualan Custom beserta spesifikasi versi 1, kalkulasi harga, desain, dan penawaran.
     */
    public function createCustomOrder(array $data, ?UploadedFile $designFile, User $actor): Penjualan
    {
        return DB::transaction(function () use ($data, $designFile, $actor) {
            $destination = $this->deliveryAddress($data);
            if (isset($data['produk_id'])) {
                Produk::where('is_active', true)->where('jenis_produk', 'custom_template')->findOrFail($data['produk_id']);
            }
            $qty = (int) $data['jumlah_pcs'];
            $opsiIds = $data['opsi_ids'] ?? [];
            $calc = $this->pricingService->calculateCustomPrice(
                qty: $qty,
                opsiIds: $opsiIds,
                produkId: $data['produk_id'] ?? null,
                bahanBakuId: $data['bahan_baku_id'] ?? null,
            );

            $hargaKesepakatan = (float) $calc['harga_kalkulasi_total'];

            $penjualan = Penjualan::create([
                'nomor_penjualan' => DocumentNumberGenerator::next('penjualan', 'nomor_penjualan', 'PJL'),
                'pelanggan_id' => $data['pelanggan_id'],
                ...$destination,
                'jenis_penjualan' => 'custom',
                'sumber_pelayanan' => $data['sumber_pelayanan'],
                'metode_penyerahan' => $data['metode_penyerahan'],
                'tanggal_transaksi' => $data['tanggal_transaksi'] ?? now()->toDateString(),
                'tanggal_diminta' => $data['jadwal_pengiriman'] ?? null,
                'form_id' => $data['form_id'] ?? null,
                'status' => StatusPenjualan::MENUNGGU_PERSETUJUAN_PELANGGAN,
                'subtotal' => $hargaKesepakatan,
                'biaya_tambahan' => 0,
                'diskon' => 0,
                'total_harga' => $hargaKesepakatan,
                'catatan' => $data['catatan_khusus'] ?? null,
                'dibuat_oleh' => $actor->id,
            ]);

            $ukuran = "{$data['panjang_cm']} x {$data['lebar_cm']} x {$data['tinggi_cm']} cm";

            $detail = DetailPenjualan::create([
                'penjualan_id' => $penjualan->id,
                'produk_id' => $data['produk_id'] ?? null,
                'harga_dasar_custom_id' => $calc['harga_dasar_custom_id'],
                'nama_item_snapshot' => $data['jenis_produk'],
                'ukuran_snapshot' => $ukuran,
                'bahan_snapshot' => $data['spesifikasi_bahan'],
                'jumlah_pcs' => $qty,
                'harga_satuan_snapshot' => round($hargaKesepakatan / max(1, $qty), 2),
                'subtotal' => $hargaKesepakatan,
                'status_pemenuhan' => 'menunggu_persetujuan',
            ]);

            $satuanId = $data['satuan_id'] ?? Satuan::query()->where('kode', 'PCS')->value('id');

            $revisi = RevisiCustom::create([
                'detail_penjualan_id' => $detail->id,
                'versi' => 1,
                'jenis_produk' => $data['jenis_produk'],
                'panjang_cm' => $data['panjang_cm'],
                'lebar_cm' => $data['lebar_cm'],
                'tinggi_cm' => $data['tinggi_cm'],
                'satuan_id' => $satuanId,
                'bahan_baku_id' => $data['bahan_baku_id'] ?? null,
                'spesifikasi_bahan' => $data['spesifikasi_bahan'],
                'warna' => $data['warna'] ?? null,
                'cetakan' => $data['cetakan'] ?? null,
                'tali' => $data['tali'] ?? null,
                'finishing' => $data['finishing'] ?? null,
                'jumlah_pcs' => $qty,
                'target_selesai' => $data['target_selesai'] ?? null,
                'catatan_khusus' => $data['catatan_khusus'] ?? null,
                'harga_dasar_per_pcs' => $calc['harga_dasar_per_pcs'],
                'total_biaya_opsi' => $calc['total_biaya_opsi'],
                'harga_kalkulasi_total' => $calc['harga_kalkulasi_total'],
                'harga_kesepakatan_total' => $hargaKesepakatan,
                'memengaruhi_produksi' => false,
                'status' => 'menunggu_persetujuan',
                'is_aktif' => true,
                'dibuat_oleh' => $actor->id,
            ]);

            foreach ($calc['breakdown'] as $biaya) {
                DetailBiayaCustom::create($biaya + ['revisi_custom_id' => $revisi->id]);
            }

            if ($designFile) {
                $path = PrivateFile::store($designFile, 'desain_custom');
                DesainCustom::create([
                    'revisi_custom_id' => $revisi->id,
                    'versi_desain' => 1,
                    'file_path' => $path,
                    'nama_file_asli' => $designFile->getClientOriginalName(),
                    'catatan_desain' => $data['catatan_desain'] ?? null,
                    'status_desain' => 'menunggu_persetujuan',
                    'diunggah_oleh' => $actor->id,
                ]);
            }

            $this->issueOffer($penjualan, $revisi, $actor);

            StatusHistoryLogger::record($penjualan, $penjualan->nomor_penjualan, null, StatusPenjualan::MENUNGGU_PERSETUJUAN_PELANGGAN->value, 'Pesanan Custom & penawaran dibuat, menunggu desain dan persetujuan pelanggan.', $actor);
            AuditLogger::record('create_penjualan_custom', $actor, $penjualan, $penjualan->nomor_penjualan, null, ['total' => $hargaKesepakatan]);

            return $penjualan;
        });
    }

    public function uploadDesain(RevisiCustom $revisi, UploadedFile $file, ?string $catatan, User $actor): DesainCustom
    {
        return DB::transaction(function () use ($revisi, $file, $catatan, $actor) {
            $sale = $this->lockCustomDraft($revisi->detailPenjualan->penjualan, true);
            $revisi->refresh();
            if ($sale->disahkan_at ? ! $this->isProposal($revisi) : ! $revisi->is_aktif) {
                throw new RuntimeException('Versi spesifikasi sudah berubah.');
            }
            if ($revisi->status === 'disetujui') {
                $this->issueOffer($sale, $revisi, $actor);
            }
            $revisi->update(['status' => 'menunggu_persetujuan']);
            $nextVer = ((int) $revisi->desainCustom()->max('versi_desain')) + 1;
            $path = PrivateFile::store($file, 'desain_custom');

            $desain = DesainCustom::create([
                'revisi_custom_id' => $revisi->id,
                'versi_desain' => $nextVer,
                'file_path' => $path,
                'nama_file_asli' => $file->getClientOriginalName(),
                'catatan_desain' => $catatan,
                'status_desain' => 'menunggu_persetujuan',
                'diunggah_oleh' => $actor->id,
            ]);

            AuditLogger::record('upload_desain_custom', $actor, $revisi->detailPenjualan->penjualan, $revisi->detailPenjualan->penjualan->nomor_penjualan, null, ['versi_desain' => $nextVer]);

            return $desain;
        });
    }

    public function createRevision(DetailPenjualan $detail, array $data, User $actor): RevisiCustom
    {
        return DB::transaction(function () use ($detail, $data, $actor) {
            $penjualan = $this->lockCustomDraft($detail->penjualan, true);
            $proposal = (bool) $penjualan->disahkan_at;
            $latest = $detail->revisiAktif()->firstOrFail();

            if ($proposal) {
                if (blank($data['catatan_khusus'] ?? null) || ! (($data['bukti_perubahan'] ?? null) instanceof UploadedFile)
                    || $detail->revisiCustom()->where('memengaruhi_produksi', true)->whereNotNull('bukti_perubahan_path')->where('is_aktif', false)->whereIn('status', ['menunggu_persetujuan', 'disetujui'])->exists()) {
                    throw new RuntimeException('Isi alasan dan bukti perubahan. Selesaikan dahulu usulan sebelumnya.');
                }
            } else {
                $latest->update(['is_aktif' => false]);
            }

            $qty = (int) ($data['jumlah_pcs'] ?? $latest->jumlah_pcs);
            $opsiIds = $data['opsi_ids'] ?? $latest->detailBiayaCustom()->pluck('opsi_custom_id')->all();
            $calc = $this->pricingService->calculateCustomPrice(
                qty: $qty,
                opsiIds: $opsiIds,
                produkId: $detail->produk_id,
                bahanBakuId: $data['bahan_baku_id'] ?? $latest->bahan_baku_id,
            );

            $hargaKesepakatan = (float) $calc['harga_kalkulasi_total'];

            $nextVer = ((int) $detail->revisiCustom()->max('versi')) + 1;
            if ($hargaKesepakatan < $penjualan->pembayaran()->where('status_verifikasi', '!=', 'ditolak')->sum('nominal')) {
                throw new RuntimeException('Kesepakatan baru kurang dari pembayaran yang sudah dicatat.');
            }

            $revisi = RevisiCustom::create([
                'detail_penjualan_id' => $detail->id,
                'versi' => $nextVer,
                'jenis_produk' => $data['jenis_produk'] ?? $latest->jenis_produk,
                'panjang_cm' => $data['panjang_cm'] ?? $latest->panjang_cm,
                'lebar_cm' => $data['lebar_cm'] ?? $latest->lebar_cm,
                'tinggi_cm' => $data['tinggi_cm'] ?? $latest->tinggi_cm,
                'satuan_id' => $latest->satuan_id,
                'bahan_baku_id' => $data['bahan_baku_id'] ?? $latest->bahan_baku_id,
                'spesifikasi_bahan' => $data['spesifikasi_bahan'] ?? $latest->spesifikasi_bahan,
                'warna' => $data['warna'] ?? $latest->warna,
                'cetakan' => $data['cetakan'] ?? $latest->cetakan,
                'tali' => $data['tali'] ?? $latest->tali,
                'finishing' => $data['finishing'] ?? $latest->finishing,
                'jumlah_pcs' => $qty,
                'target_selesai' => $data['target_selesai'] ?? $latest->target_selesai,
                'catatan_khusus' => $data['catatan_khusus'] ?? $latest->catatan_khusus,
                'harga_dasar_per_pcs' => $calc['harga_dasar_per_pcs'],
                'total_biaya_opsi' => $calc['total_biaya_opsi'],
                'harga_kalkulasi_total' => $calc['harga_kalkulasi_total'],
                'harga_kesepakatan_total' => $hargaKesepakatan,
                'memengaruhi_produksi' => $proposal,
                'bukti_perubahan_path' => isset($data['bukti_perubahan']) ? PrivateFile::store($data['bukti_perubahan'], 'perubahan') : null,
                'status' => 'menunggu_persetujuan',
                'is_aktif' => ! $proposal,
                'dibuat_oleh' => $actor->id,
            ]);

            foreach ($calc['breakdown'] as $biaya) {
                DetailBiayaCustom::create($biaya + ['revisi_custom_id' => $revisi->id]);
            }

            if (! $proposal) {
                $this->applyRevision($revisi, $penjualan, $calc['harga_dasar_custom_id']);
            }

            $this->issueOffer($penjualan, $revisi, $actor);

            AuditLogger::record('revisi_spesifikasi_custom', $actor, $penjualan, $penjualan->nomor_penjualan, ['versi' => $latest->versi], ['versi' => $nextVer]);

            return $revisi;
        });
    }

    public function recordCustomerApproval(Penjualan $penjualan, array $data, ?UploadedFile $buktiFile, User $actor): PersetujuanPelanggan
    {
        return DB::transaction(function () use ($penjualan, $data, $buktiFile, $actor) {

            $penjualan = $this->lockCustomDraft($penjualan, true);
            $detail = $penjualan->detailPenjualan()->firstOrFail();
            $revisi = $penjualan->disahkan_at
                ? $detail->revisiCustom()->where('memengaruhi_produksi', true)->whereNotNull('bukti_perubahan_path')->where('is_aktif', false)->where('status', 'menunggu_persetujuan')->latest('versi')->firstOrFail()
                : $detail->revisiAktif()->firstOrFail();
            $desain = $revisi->desainCustom()->latest('versi_desain')->first();
            $penawaran = $penjualan->penawaranHarga()->where('revisi_custom_id', $revisi->id)->latest('id')->firstOrFail();

            if (! $desain || $desain->id !== (int) ($data['desain_custom_id'] ?? 0) ||
                ! PrivateFile::disk($desain->file_path) || ! $buktiFile || ! (($data['bukti_harga'] ?? null) instanceof UploadedFile) ||
                $penawaran->id !== (int) ($data['penawaran_harga_id'] ?? 0) || $revisi->desainSah()) {
                throw new RuntimeException('Periksa versi desain, penawaran dan bukti persetujuan. Muat ulang halaman bila versi berubah.');
            }
            if (Carbon::parse($data['disetujui_pada'])->lt($penawaran->tanggal_penawaran) || Carbon::parse($data['disetujui_pada'])->isFuture()) {
                throw new RuntimeException('Tanggal persetujuan harus berada dalam masa penawaran.');
            }
            if ($penawaran->berlaku_sampai && $penawaran->berlaku_sampai->endOfDay()->lt(Carbon::parse($data['disetujui_pada']))) {
                throw new RuntimeException('Penawaran sudah berakhir. Buat revisi penawaran baru.');
            }
            $buktiPath = PrivateFile::store($buktiFile, 'persetujuan_pelanggan');

            $persetujuan = PersetujuanPelanggan::create([
                'penjualan_id' => $penjualan->id,
                'revisi_custom_id' => $revisi->id,
                'desain_custom_id' => $desain->id,
                'penawaran_harga_id' => $penawaran?->id,
                'kanal_persetujuan' => $data['kanal_persetujuan'],
                'disetujui_pada' => $data['disetujui_pada'] ?? now(),
                'bukti_path' => $buktiPath,
                'catatan' => $data['catatan'] ?? null,
                'dicatat_oleh' => $actor->id,
            ]);

            $desain->update(['status_desain' => 'disetujui']);
            $revisi->update(['status' => 'disetujui']);
            $penawaran->update(['status' => 'disetujui', 'bukti_harga_path' => PrivateFile::store($data['bukti_harga'], 'persetujuan_harga')]);
            if ($penjualan->disahkan_at) {
                $request = $revisi->permintaanProduksi()->create([
                    'nomor_permintaan' => DocumentNumberGenerator::next('permintaan_produksi', 'nomor_permintaan', 'REQ'),
                    'detail_penjualan_id' => $detail->id, 'jumlah_target' => $revisi->jumlah_pcs,
                    'target_selesai' => $revisi->target_selesai, 'status' => 'menunggu_validasi',
                    'catatan_penjualan' => $revisi->catatan_khusus, 'diajukan_oleh' => $actor->id,
                ]);
                CrossDivisionAlert::dispatch([RoleCode::KEPALA_PRODUKSI], 'Usulan revisi Custom', $request->nomor_permintaan.' menunggu keputusan.', route('produksi.permintaan.index'), $request->nomor_permintaan);
            }
            StatusHistoryLogger::record($penjualan, $penjualan->nomor_penjualan, $penjualan->status->value, $penjualan->status->value, 'Persetujuan desain & penawaran oleh pelanggan dicatat.', $actor);
            AuditLogger::record('persetujuan_pelanggan', $actor, $penjualan, $penjualan->nomor_penjualan);

            return $persetujuan;
        });
    }

    /**
     * Mengesahkan Penjualan Custom dan mengirimkan kebutuhan produksi kepada Kepala Produksi (belum menerbitkan SPK).
     */
    public function sahkanCustom(Penjualan $penjualan, User $actor): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $actor) {
            /** @var Penjualan $locked */
            $locked = Penjualan::query()->with(['detailPenjualan.revisiAktif.desainCustom', 'persetujuanPelanggan'])->whereKey($penjualan->id)->lockForUpdate()->firstOrFail();

            if ($locked->jenis_penjualan !== 'custom') {
                throw new RuntimeException('Transaksi ini bukan penjualan Custom.');
            }

            if (! in_array($locked->status, [StatusPenjualan::DRAF, StatusPenjualan::MENUNGGU_PERSETUJUAN_PELANGGAN], true)) {
                throw new RuntimeException('Transaksi Custom sudah disahkan.');
            }

            $detail = $locked->detailPenjualan->first();
            $revisi = $detail?->revisiAktif;
            if (! $detail || ! $revisi) {
                throw new RuntimeException('Spesifikasi custom tidak ditemukan.');
            }

            if (! $revisi->desainSah()) {
                throw new RuntimeException('Penjualan Custom wajib memiliki desain yang disetujui dan bukti persetujuan pelanggan sebelum disahkan.');
            }

            if ($revisi->permintaanProduksi()->exists()) {
                throw new RuntimeException('Versi ini sudah diajukan ke Produksi. Buat revisi baru setelah pengembalian.');
            }

            $offer = $revisi->persetujuanTerakhir->penawaranHarga;
            if (! PrivateFile::disk($offer->bukti_harga_path)) {
                throw new RuntimeException('Bukti persetujuan harga versi ini belum tersedia.');
            }
            $price = $this->pricingService->calculateCustomPrice($revisi->jumlah_pcs, $revisi->detailBiayaCustom->pluck('opsi_custom_id')->all(), $detail->produk_id, $revisi->bahan_baku_id);
            if ($price['harga_dasar_custom_id'] !== $detail->harga_dasar_custom_id ||
                round($price['harga_kalkulasi_total'], 2) !== (float) $locked->total_harga ||
                $locked->total_harga !== $offer->total_penawaran ||
                collect($price['breakdown'])->pluck('tarif_custom_id')->sort()->values()->all() !== $revisi->detailBiayaCustom->pluck('tarif_custom_id')->sort()->values()->all()) {
                throw new RuntimeException('Tarif atau total berubah. Buat revisi dan minta persetujuan untuk harga terbaru.');
            }
            PaymentTerms::enforce($locked);

            $permintaan = PermintaanProduksi::create([
                'nomor_permintaan' => DocumentNumberGenerator::next('permintaan_produksi', 'nomor_permintaan', 'REQ'),
                'detail_penjualan_id' => $detail->id,
                'revisi_custom_id' => $revisi->id,
                'jumlah_target' => $revisi->jumlah_pcs,
                'target_selesai' => $revisi->target_selesai,
                'status' => 'menunggu_validasi',
                'catatan_penjualan' => $revisi->catatan_khusus,
                'diajukan_oleh' => $actor->id,
            ]);

            $detail->update(['status_pemenuhan' => 'menunggu_validasi_produksi']);

            $locked->pengiriman()->firstOrCreate(['status' => 'menunggu_pengeluaran'], [
                'nomor_pengiriman' => DocumentNumberGenerator::next('pengiriman', 'nomor_pengiriman', 'KRM'),
                'penjualan_id' => $locked->id,
                'metode_penyerahan' => $locked->metode_penyerahan,
                'status' => 'menunggu_pengeluaran',
                'dicatat_oleh' => $actor->id,
            ]);

            $prevStatus = $locked->status->value;
            $locked->update([
                'status' => StatusPenjualan::DISAHKAN,
                'disahkan_oleh' => $actor->id,
                'disahkan_at' => now(),
            ]);

            StatusHistoryLogger::record(
                $locked,
                $locked->nomor_penjualan,
                $prevStatus,
                StatusPenjualan::DISAHKAN->value,
                "Penjualan Custom disahkan. Kebutuhan produksi {$permintaan->nomor_permintaan} dikirim ke Kepala Produksi untuk validasi.",
                $actor,
            );

            AuditLogger::record('sahkan_penjualan_custom', $actor, $locked, $locked->nomor_penjualan);

            CrossDivisionAlert::dispatch(
                [RoleCode::KEPALA_PRODUKSI],
                'Permintaan Produksi Custom Baru',
                "Penjualan {$locked->nomor_penjualan} telah disahkan dan menunggu validasi produksi ({$permintaan->nomor_permintaan}).",
                route('produksi.permintaan.index'),
                $permintaan->nomor_permintaan,
            );

            return $locked->fresh();
        });
    }

    public function recordPayment(Penjualan $penjualan, array $data, ?UploadedFile $buktiFile, User $actor): Pembayaran
    {
        return DB::transaction(function () use ($penjualan, $data, $buktiFile, $actor) {
            $penjualan = Penjualan::lockForUpdate()->findOrFail($penjualan->id);
            $paid = $penjualan->pembayaran()->where('status_verifikasi', '!=', 'ditolak')->sum('nominal');
            if (isset($data['saldo_sebelum']) && round($data['saldo_sebelum'] * 100) !== round(($penjualan->total_harga - $paid) * 100)) {
                throw new RuntimeException('Pembayaran berubah. Periksa sisa nominal sebelum mencatat pembayaran berikutnya.');
            }
            $this->checkPayment($penjualan, $data['nominal'], $paid);
            $buktiPath = $buktiFile ? PrivateFile::store($buktiFile, 'bukti_pembayaran') : null;

            $pembayaran = Pembayaran::create([
                'nomor_pembayaran' => DocumentNumberGenerator::next('pembayaran', 'nomor_pembayaran', 'BYR'),
                'penjualan_id' => $penjualan->id,
                'tanggal_bayar' => $data['tanggal_bayar'],
                'nominal' => $data['nominal'],
                'metode_pembayaran' => $data['metode_pembayaran'],
                'jenis_pembayaran' => $data['jenis_pembayaran'],
                'bukti_path' => $buktiPath,
                'status_verifikasi' => 'menunggu_verifikasi',
                'catatan' => $data['catatan'] ?? null,
                'dicatat_oleh' => $actor->id,
            ]);

            AuditLogger::record('catat_pembayaran', $actor, $pembayaran, $pembayaran->nomor_pembayaran, null, ['nominal' => $data['nominal']]);

            CrossDivisionAlert::dispatch(
                [RoleCode::ASISTEN_PIMPINAN],
                'Pembayaran Baru Perlu Verifikasi',
                "Bukti pembayaran {$pembayaran->nomor_pembayaran} untuk {$penjualan->nomor_penjualan} menunggu verifikasi.",
                route('penjualan.show', $penjualan),
                $pembayaran->nomor_pembayaran,
            );

            return $pembayaran;
        });
    }

    public function verifyPayment(Pembayaran $pembayaran, string $statusVerifikasi, ?string $catatan, User $actor): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $statusVerifikasi, $catatan, $actor) {
            abort_unless($actor->hasRole(RoleCode::ASISTEN_PIMPINAN), 403);
            $sale = Penjualan::lockForUpdate()->findOrFail($pembayaran->penjualan_id);
            if (! in_array($statusVerifikasi, ['tervalidasi', 'ditolak'], true)) {
                throw new RuntimeException('Keputusan pembayaran tidak dikenal.');
            }
            $locked = Pembayaran::query()->whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();

            if ($locked->status_verifikasi !== 'menunggu_verifikasi') {
                throw new RuntimeException('Pembayaran ini sudah diverifikasi sebelumnya.');
            }
            if ($statusVerifikasi === 'tervalidasi') {
                $this->checkPayment($sale, $locked->nominal, $sale->verifiedTotal());
            }

            $locked->update([
                'status_verifikasi' => $statusVerifikasi,
                'diverifikasi_oleh' => $actor->id,
                'diverifikasi_at' => now(),
                'catatan' => $catatan ? trim($locked->catatan."\nPemeriksa · ".$catatan) : $locked->catatan,
            ]);

            AuditLogger::record('verifikasi_pembayaran', $actor, $locked, $locked->nomor_pembayaran, ['status_verifikasi' => 'menunggu_verifikasi'], ['status_verifikasi' => $statusVerifikasi]);

            return $locked;
        });
    }

    public function requestCancellation(Penjualan $penjualan, string $alasan, User $actor): PembatalanPenjualan
    {
        return DB::transaction(function () use ($penjualan, $alasan, $actor) {
            $locked = Penjualan::query()->with(['alokasiStok', 'penyiapanBarang', 'pengeluaranBarang'])->whereKey($penjualan->id)->lockForUpdate()->firstOrFail();
            if ($locked->jenis_penjualan === 'custom' && $locked->disahkan_at) {
                throw new RuntimeException('Pesanan Custom yang telah disahkan perlu ditinjau bersama Produksi.');
            }
            if ($locked->status === StatusPenjualan::MENUNGGU_PEMBATALAN || $locked->status === StatusPenjualan::DIBATALKAN || $locked->status === StatusPenjualan::SELESAI) {
                throw new RuntimeException('Transaksi yang sudah selesai atau dibatalkan tidak dapat diajukan pembatalan.');
            }

            $sudahKeluar = PengeluaranBarang::query()
                ->where('penjualan_id', $locked->id)
                ->where('status', 'dikonfirmasi')
                ->exists();

            if ($sudahKeluar) {
                throw new RuntimeException('Pembatalan ditolak: barang sudah dikeluarkan dari Gudang.');
            }

            if ($locked->status === StatusPenjualan::DRAF || $locked->status === StatusPenjualan::MENUNGGU_PERSETUJUAN_PELANGGAN) {
                $pembatalan = PembatalanPenjualan::create([
                    'nomor_pembatalan' => DocumentNumberGenerator::next('pembatalan_penjualan', 'nomor_pembatalan', 'BTL'),
                    'penjualan_id' => $locked->id,
                    'alasan' => $alasan,
                    'perlu_konfirmasi_gudang' => false,
                    'status' => 'disetujui',
                    'diajukan_oleh' => $actor->id,
                    'dikonfirmasi_oleh' => $actor->id,
                    'dikonfirmasi_at' => now(),
                    'catatan_konfirmasi' => 'Pembatalan langsung atas transaksi sebelum disahkan.',
                ]);

                $prev = $locked->status->value;
                $locked->update(['status' => StatusPenjualan::DIBATALKAN]);
                StatusHistoryLogger::record($locked, $locked->nomor_penjualan, $prev, StatusPenjualan::DIBATALKAN->value, "Transaksi dibatalkan: {$alasan}", $actor);

                return $pembatalan;
            }

            $pembatalan = PembatalanPenjualan::create([
                'nomor_pembatalan' => DocumentNumberGenerator::next('pembatalan_penjualan', 'nomor_pembatalan', 'BTL'),
                'penjualan_id' => $locked->id,
                'alasan' => $alasan,
                'perlu_konfirmasi_gudang' => true,
                'status' => 'menunggu_konfirmasi',
                'diajukan_oleh' => $actor->id,
            ]);

            $prev = $locked->status->value;
            $locked->update(['status' => StatusPenjualan::MENUNGGU_PEMBATALAN]);

            StatusHistoryLogger::record($locked, $locked->nomor_penjualan, $prev, StatusPenjualan::MENUNGGU_PEMBATALAN->value, "Pengajuan pembatalan dikirim ke Kepala Gudang: {$alasan}", $actor);
            AuditLogger::record('ajukan_pembatalan_penjualan', $actor, $pembatalan, $pembatalan->nomor_pembatalan);

            CrossDivisionAlert::dispatch(
                [RoleCode::KEPALA_GUDANG],
                'Pengajuan Pembatalan Penjualan',
                "Penjualan {$locked->nomor_penjualan} diajukan batal dan membutuhkan konfirmasi Kepala Gudang untuk pelepasan alokasi.",
                route('gudang.pembatalan.index'),
                $pembatalan->nomor_pembatalan,
            );

            return $pembatalan;
        });
    }

    public function confirmCancellation(PembatalanPenjualan $pembatalan, bool $approve, ?string $catatan, User $actor): PembatalanPenjualan
    {
        return DB::transaction(function () use ($pembatalan, $approve, $catatan, $actor) {
            abort_unless($actor->hasRole(RoleCode::KEPALA_GUDANG), 403);
            $locked = PembatalanPenjualan::query()->with('penjualan.alokasiStok', 'penjualan.penyiapanBarang')->whereKey($pembatalan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'menunggu_konfirmasi') {
                throw new RuntimeException('Pengajuan pembatalan ini sudah diproses.');
            }

            $penjualan = Penjualan::lockForUpdate()->findOrFail($locked->penjualan_id);

            $sudahKeluar = PengeluaranBarang::query()
                ->where('penjualan_id', $penjualan->id)
                ->where('status', 'dikonfirmasi')
                ->exists();

            if ($approve && $sudahKeluar) {
                throw new RuntimeException('Barang sudah dikeluarkan dari Gudang sehingga pembatalan tidak dapat disetujui.');
            }

            if ($approve) {
                foreach ($penjualan->alokasiStok as $alokasi) {
                    $this->stockService->releaseAllocation(
                        $alokasi,
                        $locked->getMorphClass(),
                        $locked->id,
                        $locked->nomor_pembatalan,
                        $actor,
                        "Pelepasan alokasi karena pembatalan {$penjualan->nomor_penjualan}"
                    );
                }

                $penjualan->penyiapanBarang()->whereNotIn('status', ['selesai', 'dibatalkan'])->update(['status' => 'dibatalkan']);
                $penjualan->detailPenjualan()->update(['status_pemenuhan' => 'dibatalkan']);
                $penjualan->update(['status' => StatusPenjualan::DIBATALKAN]);

                $locked->update([
                    'status' => 'disetujui',
                    'dikonfirmasi_oleh' => $actor->id,
                    'dikonfirmasi_at' => now(),
                    'catatan_konfirmasi' => $catatan,
                ]);

                StatusHistoryLogger::record($penjualan, $penjualan->nomor_penjualan, StatusPenjualan::MENUNGGU_PEMBATALAN->value, StatusPenjualan::DIBATALKAN->value, 'Pembatalan disetujui Kepala Gudang dan alokasi stok dilepaskan.', $actor);
            } else {
                $previous = $penjualan->riwayatStatus()->where('status_ke', StatusPenjualan::MENUNGGU_PEMBATALAN->value)->latest('id')->value('status_dari');
                $penjualan->update(['status' => StatusPenjualan::from($previous)]);
                $locked->update([
                    'status' => 'ditolak',
                    'dikonfirmasi_oleh' => $actor->id,
                    'dikonfirmasi_at' => now(),
                    'catatan_konfirmasi' => $catatan,
                ]);
                StatusHistoryLogger::record($penjualan, $penjualan->nomor_penjualan, StatusPenjualan::MENUNGGU_PEMBATALAN->value, $previous, 'Pengajuan pembatalan ditolak Kepala Gudang.', $actor);
            }

            AuditLogger::record('konfirmasi_pembatalan_penjualan', $actor, $locked, $locked->nomor_pembatalan);

            return $locked;
        });
    }

    public function confirmSchedule(Penjualan $sale, string $date, User $actor): void
    {
        DB::transaction(function () use ($sale, $date, $actor): void {
            $locked = Penjualan::query()->lockForUpdate()->findOrFail($sale->id);
            if (! $locked->canIssueReceipt() || $locked->pengeluaranBarang()->exists() || $locked->tanggal_disepakati) {
                throw new RuntimeException('Jadwal hanya dapat dikonfirmasi sekali setelah pesanan sah dan sebelum barang keluar.');
            }
            $target = $locked->detailPenjualan()->first()?->revisiAktif?->target_selesai;
            if (Carbon::parse($date)->lt($locked->tanggal_transaksi) || ($target && Carbon::parse($date)->lt($target))) {
                throw new RuntimeException('Tanggal penyerahan mendahului transaksi atau target produksi.');
            }

            $locked->update(['tanggal_disepakati' => $date]);
            AuditLogger::record('konfirmasi_jadwal_penyerahan', $actor, $locked, $locked->nomor_penjualan, null, ['tanggal_disepakati' => $date]);
        });
    }

    public function updateDelivery(Pengiriman $pengiriman, array $data, User $actor): Pengiriman
    {
        return DB::transaction(function () use ($pengiriman, $data, $actor) {
            $locked = Pengiriman::query()->with('penjualan')->whereKey($pengiriman->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'diterima_pelanggan' || ! $locked->pengeluaran_barang_id) {
                throw new RuntimeException('Barang belum dikeluarkan oleh Gudang (Surat Jalan belum terbit).');
            }

            if ($data['metode_penyerahan'] !== $locked->penjualan->metode_penyerahan ||
                Carbon::parse($data['tanggal_kirim'])->lt($locked->pengeluaranBarang->tanggal_keluar) || Carbon::parse($data['tanggal_kirim'])->isFuture()) {
                throw new RuntimeException('Periksa metode penyerahan dan tanggal barang keluar.');
            }
            $newStatus = $data['metode_penyerahan'] === 'ambil_sendiri' ? 'siap_diambil' : 'dalam_pengiriman';

            $locked->update([
                'metode_penyerahan' => $data['metode_penyerahan'],
                'pihak_pengirim' => $data['pihak_pengirim'] ?? null,
                'nomor_resi' => $data['nomor_resi'] ?? null,
                'tanggal_kirim' => $data['tanggal_kirim'] ?? now()->toDateString(),
                'status' => $newStatus,
                'catatan' => $data['catatan'] ?? $locked->catatan,
            ]);

            $locked->penjualan->update([
                'status' => $newStatus === 'siap_diambil' ? StatusPenjualan::SIAP_DIAMBIL : StatusPenjualan::DIKIRIM,
            ]);

            StatusHistoryLogger::record($locked->penjualan, $locked->penjualan->nomor_penjualan, null, $newStatus, 'Informasi pengiriman diperbarui oleh Admin Penjualan.', $actor);

            return $locked;
        });
    }

    public function confirmCustomerReceipt(Pengiriman $pengiriman, array $data, ?UploadedFile $buktiFile, User $actor): Pengiriman
    {
        return DB::transaction(function () use ($pengiriman, $data, $buktiFile, $actor) {
            $locked = Pengiriman::query()->with('penjualan.detailPenjualan')->whereKey($pengiriman->id)->lockForUpdate()->firstOrFail();

            if (! $locked->pengeluaran_barang_id) {
                throw new RuntimeException('Bukti penerimaan pelanggan hanya dapat dicatat setelah Gudang mengonfirmasi pengeluaran barang.');
            }

            if ($locked->status === 'diterima_pelanggan') {
                throw new RuntimeException('Penerimaan pelanggan sudah tercatat sebelumnya.');
            }

            if (! $buktiFile || blank($data['nama_penerima'] ?? null) || empty($data['tanggal_diterima'])
                || Carbon::parse($data['tanggal_diterima'])->lt($locked->tanggal_kirim)
                || Carbon::parse($data['tanggal_diterima'])->isFuture()) {
                throw new RuntimeException('Isi nama, bukti dan waktu penerimaan sejak barang keluar hingga saat ini.');
            }
            $sale = Penjualan::lockForUpdate()->findOrFail($locked->penjualan_id);
            PaymentTerms::enforce($sale, true);
            $buktiPath = PrivateFile::store($buktiFile, 'bukti_penerimaan');

            $locked->update([
                'status' => 'diterima_pelanggan',
                'tanggal_diterima' => $data['tanggal_diterima'] ?? now(),
                'nama_penerima' => $data['nama_penerima'],
                'bukti_penerimaan_path' => $buktiPath,
                'catatan' => $data['catatan'] ?? $locked->catatan,
            ]);

            $locked->penjualan->detailPenjualan()->update(['status_pemenuhan' => 'selesai']);
            $locked->penjualan->update(['status' => StatusPenjualan::SELESAI]);

            StatusHistoryLogger::record($locked->penjualan, $locked->penjualan->nomor_penjualan, null, StatusPenjualan::SELESAI->value, "Barang diterima oleh {$data['nama_penerima']}. Transaksi selesai.", $actor);
            AuditLogger::record('terima_pelanggan', $actor, $locked->penjualan, $locked->penjualan->nomor_penjualan);

            return $locked;
        });
    }

    private function checkPayment(Penjualan $sale, string|float $amount, string|float $paid): void
    {
        if (in_array($sale->status, [StatusPenjualan::DIBATALKAN, StatusPenjualan::MENUNGGU_PEMBATALAN], true) ||
            $amount <= 0 || round($amount * 100) + round($paid * 100) > round($sale->total_harga * 100)) {
            throw new RuntimeException('Periksa status transaksi, sisa tagihan dan pembayaran yang menunggu verifikasi.');
        }
    }

    private function applyRevision(RevisiCustom $revisi, Penjualan $penjualan, int $baseId): void
    {
        $detail = $revisi->detailPenjualan;
        $qty = $revisi->jumlah_pcs;
        $hargaKesepakatan = $revisi->harga_kesepakatan_total;
        $detail->update([
            'harga_dasar_custom_id' => $baseId,
            'nama_item_snapshot' => $revisi->jenis_produk,
            'ukuran_snapshot' => "{$revisi->panjang_cm} x {$revisi->lebar_cm} x {$revisi->tinggi_cm} cm",
            'bahan_snapshot' => $revisi->spesifikasi_bahan,
            'jumlah_pcs' => $qty,
            'harga_satuan_snapshot' => round($hargaKesepakatan / max(1, $qty), 2),
            'subtotal' => $hargaKesepakatan,
        ]);

        $penjualan->update([
            'subtotal' => $hargaKesepakatan,
            'total_harga' => $hargaKesepakatan,
        ]);
    }

    public function decideRevision(PermintaanProduksi $request, bool $approve, User $actor): void
    {
        abort_unless($actor->hasRole(RoleCode::KEPALA_PRODUKSI), 403);
        $detail = $request->detailPenjualan;
        $sale = $this->lockCustomDraft($detail->penjualan, true);
        $candidate = $request->revisiCustom;
        if (! $sale->disahkan_at || $candidate->is_aktif || $candidate->detail_penjualan_id !== $detail->id || $candidate->status !== 'disetujui') {
            throw new RuntimeException('Usulan revisi ini sudah berubah.');
        }
        if (! $approve) {
            $candidate->update(['status' => 'ditolak']);

            return;
        }
        $price = $this->pricingService->calculateCustomPrice($candidate->jumlah_pcs, $candidate->detailBiayaCustom->pluck('opsi_custom_id')->all(), $detail->produk_id, $candidate->bahan_baku_id);
        if (! $candidate->desainSah(true) || ! PrivateFile::disk($candidate->bukti_perubahan_path)
            || ! PrivateFile::disk($candidate->persetujuanTerakhir->penawaranHarga->bukti_harga_path)
            || round($price['harga_kalkulasi_total'], 2) !== (float) $candidate->harga_kesepakatan_total ||
            $candidate->harga_kesepakatan_total < $sale->pembayaran()->where('status_verifikasi', '!=', 'ditolak')->sum('nominal')) {
            throw new RuntimeException('Periksa bukti, pembayaran dan tarif usulan terbaru.');
        }
        $old = $detail->revisiAktif()->firstOrFail();
        $old->update(['is_aktif' => false, 'status' => 'digantikan']);
        $old->permintaanProduksi()->whereIn('status', ['menunggu_validasi', 'disetujui'])->update(['status' => 'digantikan']);
        $candidate->update(['is_aktif' => true]);
        $this->applyRevision($candidate, $sale, $price['harga_dasar_custom_id']);
        PaymentTerms::enforce($sale);
        StatusHistoryLogger::record($sale, $sale->nomor_penjualan, $sale->status->value, $sale->status->value, 'Revisi v'.$candidate->versi.' disetujui oleh Kepala Produksi.', $actor);
    }

    private function isProposal(RevisiCustom $revision): bool
    {
        return ! $revision->is_aktif && $revision->bukti_perubahan_path && $revision->memengaruhi_produksi && $revision->status === 'menunggu_persetujuan';
    }

    private function lockCustomDraft(Penjualan $sale, bool $allowProposal = false): Penjualan
    {
        $sale = Penjualan::lockForUpdate()->findOrFail($sale->id);
        if ($allowProposal && $sale->jenis_penjualan === 'custom' && $sale->status === StatusPenjualan::DISAHKAN &&
            ! $sale->detailPenjualan()->whereHas('permintaanProduksi.spkProduksi')->exists()) {
            return $sale;
        }
        if ($sale->jenis_penjualan !== 'custom' || $sale->disahkan_at ||
            ! in_array($sale->status, [StatusPenjualan::DRAF, StatusPenjualan::MENUNGGU_PERSETUJUAN_PELANGGAN], true)) {
            throw new RuntimeException('Perubahan desain hanya tersedia untuk pesanan Custom sebelum pengesahan.');
        }

        return $sale;
    }

    private function issueOffer(Penjualan $penjualan, RevisiCustom $revisi, User $actor): void
    {
        PenawaranHarga::create([
            'nomor_penawaran' => DocumentNumberGenerator::next('penawaran_harga', 'nomor_penawaran', 'PNW'),
            'penjualan_id' => $penjualan->id,
            'revisi_custom_id' => $revisi->id,
            'tanggal_penawaran' => now()->toDateString(),
            'berlaku_sampai' => now()->addDays(7)->toDateString(),
            'total_penawaran' => $revisi->harga_kesepakatan_total,
            'status' => 'dikirim',
            'dibuat_oleh' => $actor->id,
        ]);
    }
}
