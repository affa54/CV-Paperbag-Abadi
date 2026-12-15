<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenerimaanSupplier extends Model
{
    protected $table = 'penerimaan_supplier';

    protected $fillable = [
        'nomor_penerimaan',
        'purchase_order_id',
        'klaim_supplier_id',
        'jenis_penerimaan',
        'tanggal_terima',
        'nomor_surat_jalan_supplier',
        'status',
        'catatan',
        'diterima_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terima' => 'date',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function klaimSupplier(): BelongsTo
    {
        return $this->belongsTo(KlaimSupplier::class, 'klaim_supplier_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaanSupplier::class, 'penerimaan_supplier_id');
    }
}
