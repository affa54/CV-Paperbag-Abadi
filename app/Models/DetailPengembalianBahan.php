<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPengembalianBahan extends Model
{
    protected $table = 'detail_pengembalian_bahan';

    protected $fillable = [
        'pengembalian_bahan_id',
        'detail_penyerahan_bahan_id',
        'bahan_baku_id',
        'lokasi_penyimpanan_id',
        'qty_diajukan',
        'qty_diterima_aktual',
        'qty_layak',
        'qty_rusak',
        'kondisi',
    ];

    protected function casts(): array
    {
        return [
            'qty_diajukan' => 'decimal:4',
            'qty_diterima_aktual' => 'decimal:4',
            'qty_layak' => 'decimal:4',
            'qty_rusak' => 'decimal:4',
        ];
    }

    public function pengembalianBahan(): BelongsTo
    {
        return $this->belongsTo(PengembalianBahan::class, 'pengembalian_bahan_id');
    }

    public function detailPenyerahan(): BelongsTo
    {
        return $this->belongsTo(DetailPenyerahanBahan::class, 'detail_penyerahan_bahan_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class, 'lokasi_penyimpanan_id');
    }
}
