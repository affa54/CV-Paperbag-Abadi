<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPr extends Model
{
    protected $table = 'detail_pr';

    protected $fillable = [
        'purchase_requisition_id',
        'bahan_baku_id',
        'satuan_id',
        'stok_saat_pengajuan',
        'kebutuhan_produksi',
        'qty_diminta',
        'qty_disetujui',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'stok_saat_pengajuan' => 'decimal:4',
            'kebutuhan_produksi' => 'decimal:4',
            'qty_diminta' => 'decimal:4',
            'qty_disetujui' => 'decimal:4',
        ];
    }

    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'purchase_requisition_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function detailPo(): HasMany
    {
        return $this->hasMany(DetailPo::class, 'detail_pr_id');
    }
}
