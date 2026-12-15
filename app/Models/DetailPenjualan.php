<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DetailPenjualan extends Model
{
    protected $table = 'detail_penjualan';

    protected $fillable = [
        'penjualan_id',
        'produk_id',
        'harga_produk_id',
        'harga_dasar_custom_id',
        'nama_item_snapshot',
        'ukuran_snapshot',
        'bahan_snapshot',
        'jumlah_pcs',
        'harga_satuan_snapshot',
        'subtotal',
        'status_pemenuhan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pcs' => 'integer',
            'harga_satuan_snapshot' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function hargaProduk(): BelongsTo
    {
        return $this->belongsTo(HargaProduk::class, 'harga_produk_id');
    }

    public function hargaDasarCustom(): BelongsTo
    {
        return $this->belongsTo(HargaDasarCustom::class, 'harga_dasar_custom_id');
    }

    public function revisiCustom(): HasMany
    {
        return $this->hasMany(RevisiCustom::class, 'detail_penjualan_id');
    }

    public function revisiAktif(): HasOne
    {
        return $this->hasOne(RevisiCustom::class, 'detail_penjualan_id')->where('is_aktif', true);
    }

    public function permintaanProduksi(): HasMany
    {
        return $this->hasMany(PermintaanProduksi::class, 'detail_penjualan_id');
    }

    public function alokasiStok(): HasMany
    {
        return $this->hasMany(AlokasiStok::class, 'detail_penjualan_id');
    }
}
