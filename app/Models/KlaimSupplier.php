<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KlaimSupplier extends Model
{
    protected $table = 'klaim_supplier';

    protected $fillable = [
        'nomor_klaim',
        'penerimaan_supplier_id',
        'detail_penerimaan_supplier_id',
        'purchase_order_id',
        'supplier_id',
        'bahan_baku_id',
        'qty_gagal',
        'alasan_klaim',
        'bukti_path',
        'tindak_lanjut',
        'status',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'qty_gagal' => 'decimal:4',
        ];
    }

    public function penerimaanSupplier(): BelongsTo
    {
        return $this->belongsTo(PenerimaanSupplier::class, 'penerimaan_supplier_id');
    }

    public function detailPenerimaan(): BelongsTo
    {
        return $this->belongsTo(DetailPenerimaanSupplier::class, 'detail_penerimaan_supplier_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function returSupplier(): HasMany
    {
        return $this->hasMany(ReturSupplier::class, 'klaim_supplier_id');
    }

    public function penggantianSupplier(): HasMany
    {
        return $this->hasMany(PenggantianSupplier::class, 'klaim_supplier_id');
    }
    public function sisaRetur(): float
    {
        return round($this->qty_gagal - $this->returSupplier()->sum('qty_retur'),4);
    }

    public function sisaPenggantian(): float
    {
        return round($this->returSupplier()->sum('qty_retur') - $this->penggantianSupplier()->sum('qty_pengganti_lolos') - $this->penggantianSupplier()->sum('qty_pengganti_gagal'),4);
    }
}
