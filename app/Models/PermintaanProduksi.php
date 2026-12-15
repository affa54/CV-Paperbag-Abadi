<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PermintaanProduksi extends Model
{
    protected $table = 'permintaan_produksi';

    protected $fillable = [
        'nomor_permintaan',
        'detail_penjualan_id',
        'revisi_custom_id',
        'jumlah_target',
        'target_selesai',
        'status',
        'catatan_penjualan',
        'catatan_validasi',
        'diajukan_oleh',
        'divalidasi_oleh',
        'divalidasi_at',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_target' => 'integer',
            'target_selesai' => 'date',
            'divalidasi_at' => 'datetime',
        ];
    }

    public function detailPenjualan(): BelongsTo
    {
        return $this->belongsTo(DetailPenjualan::class, 'detail_penjualan_id');
    }

    public function revisiCustom(): BelongsTo
    {
        return $this->belongsTo(RevisiCustom::class, 'revisi_custom_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'divalidasi_oleh');
    }

    public function spkProduksi(): HasOne
    {
        return $this->hasOne(SpkProduksi::class, 'permintaan_produksi_id');
    }
}
