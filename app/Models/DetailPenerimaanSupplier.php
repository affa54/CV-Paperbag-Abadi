<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPenerimaanSupplier extends Model
{
    protected $table = 'detail_penerimaan_supplier';

    protected $fillable = [
        'penerimaan_supplier_id',
        'detail_po_id',
        'bahan_baku_id',
        'lokasi_penyimpanan_id',
        'qty_datang',
        'qty_diperiksa',
        'qty_lolos',
        'qty_gagal',
        'kondisi',
        'catatan_qc',
    ];

    protected function casts(): array
    {
        return [
            'qty_datang' => 'decimal:4',
            'qty_diperiksa' => 'decimal:4',
            'qty_lolos' => 'decimal:4',
            'qty_gagal' => 'decimal:4',
        ];
    }

    public function penerimaanSupplier(): BelongsTo
    {
        return $this->belongsTo(PenerimaanSupplier::class, 'penerimaan_supplier_id');
    }

    public function detailPo(): BelongsTo
    {
        return $this->belongsTo(DetailPo::class, 'detail_po_id');
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }

    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class, 'lokasi_penyimpanan_id');
    }

    public function klaimSupplier(): HasMany
    {
        return $this->hasMany(KlaimSupplier::class, 'detail_penerimaan_supplier_id');
    }
}
