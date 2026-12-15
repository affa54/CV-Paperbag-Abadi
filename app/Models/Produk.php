<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Produk extends Model
{
    protected $table = 'produk';

    protected $fillable = [
        'kode_produk',
        'nama',
        'jenis_produk',
        'satuan_id',
        'ukuran_teks',
        'panjang_cm',
        'lebar_cm',
        'tinggi_cm',
        'bahan_utama',
        'gramatur',
        'warna_default',
        'jenis_tali_default',
        'finishing_default',
        'foto_path',
        'stok_minimum',
        'deskripsi',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'panjang_cm' => 'decimal:2',
            'lebar_cm' => 'decimal:2',
            'tinggi_cm' => 'decimal:2',
            'stok_minimum' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hargaProduk(): HasMany
    {
        return $this->hasMany(HargaProduk::class, 'produk_id');
    }

    public function hargaAktif(): HasMany
    {
        return $this->hargaProduk()
            ->where('is_active', true)
            ->whereDate('berlaku_mulai', '<=', today())
            ->where(fn ($query) => $query->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', today()))
            ->orderByDesc('min_qty')->orderByDesc('berlaku_mulai')->orderByDesc('id');
    }

    public function itemPersediaan(): HasOne
    {
        return $this->hasOne(ItemPersediaan::class, 'produk_id');
    }

    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'produk_id');
    }

    public function spkProduksi(): HasMany
    {
        return $this->hasMany(SpkProduksi::class, 'produk_id');
    }
}
