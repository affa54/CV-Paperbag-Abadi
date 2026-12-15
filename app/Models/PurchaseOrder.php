<?php

namespace App\Models;

use App\Enums\StatusPengadaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $table = 'purchase_order';

    protected $fillable = [
        'nomor_po',
        'purchase_requisition_id',
        'supplier_id',
        'tanggal_po',
        'eta',
        'status',
        'total_nilai',
        'catatan',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_po' => 'date',
            'eta' => 'date',
            'status' => StatusPengadaan::class,
            'total_nilai' => 'decimal:2',
        ];
    }

    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'purchase_requisition_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function detailPo(): HasMany
    {
        return $this->hasMany(DetailPo::class, 'purchase_order_id');
    }

    public function penerimaanSupplier(): HasMany
    {
        return $this->hasMany(PenerimaanSupplier::class, 'purchase_order_id');
    }

    public function klaimSupplier(): HasMany
    {
        return $this->hasMany(KlaimSupplier::class, 'purchase_order_id');
    }
}
