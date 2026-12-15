<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermintaanBahan extends Model
{
    protected $table = 'permintaan_bahan';

    protected $fillable = [
        'nomor_permintaan',
        'spk_produksi_id',
        'bom_produksi_id',
        'tanggal_dibutuhkan',
        'status',
        'catatan',
        'diajukan_oleh',
        'diajukan_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dibutuhkan' => 'date',
            'diajukan_at' => 'datetime',
        ];
    }

    public function spkProduksi(): BelongsTo
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_produksi_id');
    }

    public function bomProduksi(): BelongsTo
    {
        return $this->belongsTo(BomProduksi::class, 'bom_produksi_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function detailPermintaan(): HasMany
    {
        return $this->hasMany(DetailPermintaanBahan::class, 'permintaan_bahan_id');
    }

    public function penyerahanBahan(): HasMany
    {
        return $this->hasMany(PenyerahanBahan::class, 'permintaan_bahan_id');
    }
}
