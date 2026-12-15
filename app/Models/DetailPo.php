<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPo extends Model
{
    protected $table = 'detail_po';

    protected $fillable = [
        'purchase_order_id',
        'detail_pr_id',
        'bahan_baku_id',
        'satuan_id',
        'qty_dipesan',
        'qty_diterima_lolos',
        'harga_satuan',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'qty_dipesan' => 'decimal:4',
            'qty_diterima_lolos' => 'decimal:4',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function detailPr(): BelongsTo
    {
        return $this->belongsTo(DetailPr::class, 'detail_pr_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaanSupplier::class, 'detail_po_id');
    }
}
