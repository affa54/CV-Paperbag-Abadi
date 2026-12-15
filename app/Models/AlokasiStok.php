<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlokasiStok extends Model
{
    protected $table = 'alokasi_stok';

    protected $fillable = [
        'penjualan_id',
        'detail_penjualan_id',
        'persediaan_id',
        'qty_dialokasikan',
        'qty_dikeluarkan',
        'status',
        'dialokasikan_oleh',
        'dialokasikan_at',
    ];

    protected function casts(): array
    {
        return [
            'qty_dialokasikan' => 'decimal:4',
            'qty_dikeluarkan' => 'decimal:4',
            'dialokasikan_at' => 'datetime',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function detailPenjualan(): BelongsTo
    {
        return $this->belongsTo(DetailPenjualan::class, 'detail_penjualan_id');
    }

    public function persediaan(): BelongsTo
    {
        return $this->belongsTo(Persediaan::class, 'persediaan_id');
    }

    public function dialokasikanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dialokasikan_oleh');
    }
}
