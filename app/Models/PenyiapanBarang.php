<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenyiapanBarang extends Model
{
    protected $table = 'penyiapan_barang';

    protected $fillable = [
        'nomor_penyiapan',
        'penjualan_id',
        'status',
        'petugas_id',
        'picking_selesai_at',
        'packing_selesai_at',
        'catatan_kemasan',
    ];

    protected function casts(): array
    {
        return [
            'picking_selesai_at' => 'datetime',
            'packing_selesai_at' => 'datetime',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function detailPenyiapan(): HasMany
    {
        return $this->hasMany(DetailPenyiapan::class, 'penyiapan_barang_id');
    }

    public function pengeluaranBarang(): HasMany
    {
        return $this->hasMany(PengeluaranBarang::class, 'penyiapan_barang_id');
    }
}
