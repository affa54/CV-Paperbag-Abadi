<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenyerahanBahan extends Model
{
    protected $table = 'detail_penyerahan_bahan';

    protected $fillable = [
        'penyerahan_bahan_id',
        'detail_permintaan_bahan_id',
        'persediaan_id',
        'qty_diserahkan',
    ];

    protected function casts(): array
    {
        return [
            'qty_diserahkan' => 'decimal:4',
        ];
    }

    public function penyerahanBahan(): BelongsTo
    {
        return $this->belongsTo(PenyerahanBahan::class, 'penyerahan_bahan_id');
    }

    public function detailPermintaan(): BelongsTo
    {
        return $this->belongsTo(DetailPermintaanBahan::class, 'detail_permintaan_bahan_id');
    }

    public function persediaan(): BelongsTo
    {
        return $this->belongsTo(Persediaan::class, 'persediaan_id');
    }
    public function pengembalian(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DetailPengembalianBahan::class, 'detail_penyerahan_bahan_id');
    }
}
