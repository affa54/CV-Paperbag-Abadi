<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierBahan extends Model
{
    protected $table = 'supplier_bahan';

    protected $fillable = [
        'supplier_id',
        'bahan_baku_id',
        'harga_estimasi',
        'lead_time_hari',
        'min_order_qty',
        'is_utama',
    ];

    protected function casts(): array
    {
        return [
            'harga_estimasi' => 'decimal:2',
            'lead_time_hari' => 'integer',
            'min_order_qty' => 'decimal:4',
            'is_utama' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }
}
