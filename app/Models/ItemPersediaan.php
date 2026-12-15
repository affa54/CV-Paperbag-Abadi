<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemPersediaan extends Model
{
    protected $table = 'item_persediaan';

    protected $fillable = [
        'kode_item',
        'jenis_item',
        'bahan_baku_id',
        'produk_id',
        'detail_penjualan_id',
        'satuan_id',
    ];

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function detailPenjualan(): BelongsTo
    {
        return $this->belongsTo(DetailPenjualan::class, 'detail_penjualan_id');
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function persediaan(): HasMany
    {
        return $this->hasMany(Persediaan::class, 'item_persediaan_id');
    }
    public function namaTampil(): string
    {
        if ($this->jenis_item === 'custom' && $this->detailPenjualan) {
            return $this->detailPenjualan->nama_item_snapshot.' · '.$this->detailPenjualan->penjualan->nomor_penjualan;
        }

        return $this->bahanBaku?->nama ?? $this->produk?->nama ?? $this->kode_item;
    }
}
