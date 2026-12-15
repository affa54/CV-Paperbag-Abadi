<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HargaProduk extends Model
{
    protected $table = 'harga_produk';

    protected $fillable = [
        'produk_id',
        'min_qty',
        'max_qty',
        'harga_satuan',
        'berlaku_mulai',
        'berlaku_sampai',
        'is_active',
        'catatan',
        'ditetapkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'min_qty' => 'integer',
            'max_qty' => 'integer',
            'harga_satuan' => 'decimal:2',
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function ditetapkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }
}
