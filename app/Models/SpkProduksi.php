<?php

namespace App\Models;

use App\Enums\StatusSpk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SpkProduksi extends Model
{
    protected $table = 'spk_produksi';

    protected $fillable = [
        'nomor_spk',
        'jenis_spk',
        'permintaan_produksi_id',
        'produk_id',
        'nama_produk_snapshot',
        'spesifikasi_snapshot',
        'jumlah_target',
        'jumlah_selesai_baik',
        'jumlah_rusak_permanen',
        'prioritas',
        'tanggal_target_selesai',
        'rencana_mulai',
        'rencana_selesai',
        'aktual_mulai',
        'aktual_selesai',
        'jadwal_status',
        'catatan_jadwal',
        'dijadwalkan_oleh',
        'instruksi_kerja',
        'status',
        'diterbitkan_oleh',
        'diterbitkan_at',
        'ditutup_oleh',
        'ditutup_at',
        'catatan_penutupan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_target' => 'integer',
            'jumlah_selesai_baik' => 'integer',
            'jumlah_rusak_permanen' => 'integer',
            'tanggal_target_selesai' => 'date',
            'rencana_mulai' => 'datetime',
            'rencana_selesai' => 'datetime',
            'aktual_mulai' => 'datetime',
            'aktual_selesai' => 'datetime',
            'status' => StatusSpk::class,
            'diterbitkan_at' => 'datetime',
            'ditutup_at' => 'datetime',
        ];
    }

    public function permintaanProduksi(): BelongsTo
    {
        return $this->belongsTo(PermintaanProduksi::class, 'permintaan_produksi_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }

    public function penutup(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    public function tahapan(): HasMany
    {
        return $this->hasMany(SpkTahap::class, 'spk_produksi_id')->orderBy('urutan');
    }

    public function bom(): HasMany
    {
        return $this->hasMany(BomProduksi::class, 'spk_produksi_id');
    }

    public function bomAktif(): HasOne
    {
        return $this->hasOne(BomProduksi::class, 'spk_produksi_id')->where('is_aktif', true);
    }

    public function permintaanBahan(): HasMany
    {
        return $this->hasMany(PermintaanBahan::class, 'spk_produksi_id');
    }

    public function batchProduksi(): HasMany
    {
        return $this->hasMany(BatchProduksi::class, 'spk_produksi_id');
    }

    public function pengajuanQc(): HasMany
    {
        return $this->hasMany(PengajuanQc::class, 'spk_produksi_id');
    }

    public function hasilProduksi(): HasMany
    {
        return $this->hasMany(HasilProduksi::class, 'spk_produksi_id');
    }

    public function serahTerimaProduksi(): HasMany
    {
        return $this->hasMany(SerahTerimaProduksi::class, 'spk_produksi_id');
    }

    public function pengembalianBahan(): HasMany
    {
        return $this->hasMany(PengembalianBahan::class, 'spk_produksi_id');
    }

    public function ditugaskanKe(User $operator): bool
    {
        return $this->tahapan()->whereHas('penugasanOperator', fn ($query) => $query->where('operator_id', $operator->id))->exists();
    }

    public function kapasitasBahan(): int
    {
        $lines = $this->bomAktif?->detailBom;
        if (! $lines || $lines->isEmpty()) {
            return 0;
        }
        $issued = $this->permintaanBahan->flatMap->detailPermintaan->groupBy('detail_bom_id');
        $returned = $this->pengembalianBahan->flatMap->detailPengembalian->groupBy('bahan_baku_id');
        $capacity = $this->jumlah_target;
        foreach ($lines as $line) {
            $net = ($issued->get($line->id)?->sum('qty_diserahkan') ?? 0) - ($returned->get($line->bahan_baku_id)?->sum('qty_diterima_aktual') ?? 0);
            if ($line->kebutuhan_per_unit <= 0) {
                return 0;
            }
            $capacity = min($capacity, (int) floor(round($net / $line->kebutuhan_per_unit, 6)));
        }

        return max(0, $capacity);
    }

    public function ensureQualityCleared(): void
    {
        $required = $this->tahapan->where('wajib_qc', true);
        if (! $required->contains('titik_qc_kode', 'qc_pra_packing') || $this->jumlah_selesai_baik < 1
            || $required->contains(fn (SpkTahap $stage): bool => $stage->qty_lolos_qc < $this->jumlah_selesai_baik)
            || $this->jumlah_selesai_baik !== (int) $this->hasilProduksi()->sum('qty_hasil_baik')) {
            throw new \RuntimeException('Jumlah produk baik harus didukung hasil seluruh QC wajib termasuk Pra-Packing.');
        }
        if ($this->pengajuanQc()->where('status', '!=', 'selesai')->exists()
            || $this->tahapan()->whereHas('rework', fn ($q) => $q->whereNotIn('status', ['selesai_lolos', 'rusak_permanen', 'diteruskan']))->exists()
            || RusakPermanen::whereHas('pemeriksaanQc.pengajuanQc', fn ($q) => $q->where('spk_produksi_id', $this->id))->where('status', 'menunggu_keputusan')->exists()) {
            throw new \RuntimeException('Selesaikan seluruh antrean QC, rework dan keputusan rusak sebelum serah terima.');
        }
    }

    public function ensureOpen(): void
    {
        if ($this->status === StatusSpk::DRAF) {
            throw new \RuntimeException('Terbitkan SPK sebelum memulai pekerjaan.');
        }
        if (in_array($this->status, [StatusSpk::DITUTUP, StatusSpk::DISERAHKAN], true)) {
            throw new \RuntimeException('SPK sudah diserahkan atau ditutup.');
        }
        if ($this->jenis_spk === 'custom' && ! $this->permintaanProduksi?->revisiCustom?->desainSah()) {
            throw new \RuntimeException('Desain dan bukti persetujuan sah diperlukan sebelum melanjutkan produksi.');
        }
    }
}
