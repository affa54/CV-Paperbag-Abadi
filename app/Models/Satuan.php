<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satuan extends Model
{
    protected $table = 'satuan';

    protected $fillable = [
        'kode',
        'nama',
        'is_desimal',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_desimal' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'satuan_id');
    }

    public function bahanBaku(): HasMany
    {
        return $this->hasMany(BahanBaku::class, 'satuan_id');
    }
}
