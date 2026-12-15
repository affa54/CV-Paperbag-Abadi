<?php

namespace App\Models;

use App\Support\PrivateFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RevisiCustom extends Model
{
    protected $table = 'revisi_custom';

    protected $fillable = [
        'detail_penjualan_id',
        'versi',
        'jenis_produk',
        'panjang_cm',
        'lebar_cm',
        'tinggi_cm',
        'satuan_id',
        'bahan_baku_id',
        'spesifikasi_bahan',
        'warna',
        'cetakan',
        'tali',
        'finishing',
        'jumlah_pcs',
        'target_selesai',
        'catatan_khusus',
        'harga_dasar_per_pcs',
        'total_biaya_opsi',
        'harga_kalkulasi_total',
        'harga_kesepakatan_total',
        'memengaruhi_produksi', 'bukti_perubahan_path',
        'status',
        'is_aktif',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'panjang_cm' => 'decimal:2',
            'lebar_cm' => 'decimal:2',
            'tinggi_cm' => 'decimal:2',
            'jumlah_pcs' => 'integer',
            'target_selesai' => 'date',
            'harga_dasar_per_pcs' => 'decimal:2',
            'total_biaya_opsi' => 'decimal:2',
            'harga_kalkulasi_total' => 'decimal:2',
            'harga_kesepakatan_total' => 'decimal:2',
            'memengaruhi_produksi' => 'boolean',
            'is_aktif' => 'boolean',
        ];
    }

    public function detailPenjualan(): BelongsTo
    {
        return $this->belongsTo(DetailPenjualan::class, 'detail_penjualan_id');
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function detailBiayaCustom(): HasMany
    {
        return $this->hasMany(DetailBiayaCustom::class, 'revisi_custom_id');
    }

    public function desainCustom(): HasMany
    {
        return $this->hasMany(DesainCustom::class, 'revisi_custom_id');
    }

    public function permintaanProduksi(): HasMany
    {
        return $this->hasMany(PermintaanProduksi::class, 'revisi_custom_id');
    }

    public function persetujuanTerakhir(): HasOne
    {
        return $this->hasOne(PersetujuanPelanggan::class, 'revisi_custom_id')->latestOfMany();
    }

    public function desainSah(bool $usulan = false): ?DesainCustom
    {
        $approval = $this->persetujuanTerakhir;
        $design = $approval?->desainCustom;
        $offer = $approval?->penawaranHarga;
        if ((! $this->is_aktif && ! ($usulan && $this->memengaruhi_produksi)) || $this->status !== 'disetujui' ||
            $design?->status_desain !== 'disetujui' || $design->revisi_custom_id !== $this->id ||
            $approval->penjualan_id !== $this->detailPenjualan->penjualan_id ||
            $offer?->status !== 'disetujui' || $offer->revisi_custom_id !== $this->id ||
            $offer->penjualan_id !== $approval->penjualan_id || $offer->total_penawaran !== $this->harga_kesepakatan_total ||
            $design->id !== $this->desainCustom->sortByDesc('versi_desain')->first()?->id ||
            ! PrivateFile::disk($approval->bukti_path) || ! PrivateFile::disk($design->file_path)) {
            return null;
        }

        return $design;
    }
}
