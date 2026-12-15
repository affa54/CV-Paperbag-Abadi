<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailStockOpname extends Model
{
    protected $table = 'detail_stock_opname';

    protected $fillable = [
        'stock_opname_id',
        'persediaan_id',
        'stok_sistem',
        'stok_fisik',
        'selisih',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'stok_sistem' => 'decimal:4',
            'stok_fisik' => 'decimal:4',
            'selisih' => 'decimal:4',
        ];
    }

    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id');
    }

    public function persediaan(): BelongsTo
    {
        return $this->belongsTo(Persediaan::class, 'persediaan_id');
    }
}
