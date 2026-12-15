<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPermintaanBahan extends Model
{
    protected $table = 'detail_permintaan_bahan';

    protected $fillable = [
        'permintaan_bahan_id',
        'detail_bom_id',
        'bahan_baku_id',
        'satuan_id',
        'qty_diminta',
        'qty_diserahkan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'qty_diminta' => 'decimal:4',
            'qty_diserahkan' => 'decimal:4',
        ];
    }

    public function permintaanBahan(): BelongsTo
    {
        return $this->belongsTo(PermintaanBahan::class, 'permintaan_bahan_id');
    }

    public function detailBom(): BelongsTo
    {
        return $this->belongsTo(DetailBom::class, 'detail_bom_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function detailPenyerahan(): HasMany
    {
        return $this->hasMany(DetailPenyerahanBahan::class, 'detail_permintaan_bahan_id');
    }
}
