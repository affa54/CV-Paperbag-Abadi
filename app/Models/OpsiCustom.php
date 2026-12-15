<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OpsiCustom extends Model
{
    protected $table = 'opsi_custom';

    protected $fillable = [
        'kategori',
        'kode_opsi',
        'nama_opsi',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function tarifCustom(): HasMany
    {
        return $this->hasMany(TarifCustom::class, 'opsi_custom_id');
    }
}
