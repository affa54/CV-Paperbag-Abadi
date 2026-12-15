<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'memengaruhi_produksi',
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
}
