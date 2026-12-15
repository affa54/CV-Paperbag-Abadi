<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BahanBaku extends Model
{
    protected $table = 'bahan_baku';

    protected $fillable = [
        'kode_bahan',
        'nama',
        'kategori',
        'satuan_id',
        'lokasi_default_id',
        'stok_minimum',
        'lead_time_hari',
        'spesifikasi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stok_minimum' => 'decimal:4',
            'lead_time_hari' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function lokasiDefault(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class, 'lokasi_default_id');
    }

    public function supplier(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class, 'supplier_bahan', 'bahan_baku_id', 'supplier_id')
            ->withPivot(['harga_estimasi', 'lead_time_hari', 'min_order_qty', 'is_utama'])
            ->withTimestamps();
    }

    public function setPrimarySupplier(int $id): void
    {
        $supplier = Supplier::where('is_active', true)->lockForUpdate()->findOrFail($id);
        $this->supplier()->wherePivot('is_utama', true)->get()->each(function (Supplier $old) use ($supplier): void {
            if (! $old->is($supplier)) {
                $this->supplier()->updateExistingPivot($old->id, ['is_utama' => false]);
            }
        });
        $this->supplier()->syncWithoutDetaching([$id => ['is_utama' => true]]);
    }

    public function itemPersediaan(): HasOne
    {
        return $this->hasOne(ItemPersediaan::class, 'bahan_baku_id');
    }

    public function detailBom(): HasMany
    {
        return $this->hasMany(DetailBom::class, 'bahan_baku_id');
    }
}
