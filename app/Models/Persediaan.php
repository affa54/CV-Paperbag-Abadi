<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Persediaan extends Model
{
    protected $table = 'persediaan';

    protected $fillable = [
        'item_persediaan_id',
        'lokasi_penyimpanan_id',
        'stok_fisik',
        'stok_layak',
        'stok_teralokasi',
        'stok_karantina',
    ];

    protected function casts(): array
    {
        return [
            'stok_fisik' => 'decimal:4',
            'stok_layak' => 'decimal:4',
            'stok_teralokasi' => 'decimal:4',
            'stok_karantina' => 'decimal:4',
        ];
    }

    public function itemPersediaan(): BelongsTo
    {
        return $this->belongsTo(ItemPersediaan::class, 'item_persediaan_id');
    }

    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class, 'lokasi_penyimpanan_id');
    }

    public function alokasiStok(): HasMany
    {
        return $this->hasMany(AlokasiStok::class, 'persediaan_id');
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'persediaan_id');
    }

    /**
     * Stok tersedia = stok layak dikurangi alokasi aktif yang belum dipenuhi.
     */
    public function getStokTersediaAttribute(): float
    {
        return max(0.0, (float) $this->stok_layak - (float) $this->stok_teralokasi);
    }
}
