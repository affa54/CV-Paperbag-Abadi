<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $table = 'supplier';

    protected $fillable = [
        'kode_supplier',
        'nama',
        'alamat',
        'kota',
        'kontak_person',
        'no_telepon',
        'email',
        'catatan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function bahanBaku(): BelongsToMany
    {
        return $this->belongsToMany(BahanBaku::class, 'supplier_bahan', 'supplier_id', 'bahan_baku_id')
            ->withPivot(['harga_estimasi', 'lead_time_hari', 'min_order_qty', 'is_utama'])
            ->withTimestamps();
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'supplier_id');
    }

    public function klaimSupplier(): HasMany
    {
        return $this->hasMany(KlaimSupplier::class, 'supplier_id');
    }
}
