<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenggantianSupplier extends Model
{
    protected $table = 'penggantian_supplier';

    protected $fillable = [
        'klaim_supplier_id',
        'penerimaan_supplier_id',
        'qty_pengganti_lolos',
        'qty_pengganti_gagal',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'qty_pengganti_lolos' => 'decimal:4',
            'qty_pengganti_gagal' => 'decimal:4',
        ];
    }

    public function klaimSupplier(): BelongsTo
    {
        return $this->belongsTo(KlaimSupplier::class, 'klaim_supplier_id');
    }

    public function penerimaanSupplier(): BelongsTo
    {
        return $this->belongsTo(PenerimaanSupplier::class, 'penerimaan_supplier_id');
    }
}
