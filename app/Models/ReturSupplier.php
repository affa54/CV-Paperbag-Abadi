<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturSupplier extends Model
{
    protected $table = 'retur_supplier';

    protected $fillable = [
        'nomor_retur',
        'klaim_supplier_id',
        'persediaan_id',
        'qty_retur',
        'tanggal_retur',
        'status',
        'catatan',
        'dikonfirmasi_oleh',
        'dikonfirmasi_at',
    ];

    protected function casts(): array
    {
        return [
            'qty_retur' => 'decimal:4',
            'tanggal_retur' => 'date',
            'dikonfirmasi_at' => 'datetime',
        ];
    }

    public function klaimSupplier(): BelongsTo
    {
        return $this->belongsTo(KlaimSupplier::class, 'klaim_supplier_id');
    }

    public function persediaan(): BelongsTo
    {
        return $this->belongsTo(Persediaan::class, 'persediaan_id');
    }

    public function konfirmator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }
}
