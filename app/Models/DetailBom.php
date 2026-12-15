<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailBom extends Model
{
    protected $table = 'detail_bom';

    protected $fillable = [
        'bom_produksi_id',
        'bahan_baku_id',
        'satuan_id',
        'kebutuhan_per_unit',
        'jumlah_target_unit',
        'toleransi_persen',
        'kebutuhan_total',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'kebutuhan_per_unit' => 'decimal:4',
            'jumlah_target_unit' => 'integer',
            'toleransi_persen' => 'decimal:2',
            'kebutuhan_total' => 'decimal:4',
        ];
    }

    public function bomProduksi(): BelongsTo
    {
        return $this->belongsTo(BomProduksi::class, 'bom_produksi_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }
}
