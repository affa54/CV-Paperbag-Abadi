<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LokasiPenyimpanan extends Model
{
    protected $table = 'lokasi_penyimpanan';

    protected $fillable = [
        'kode_lokasi',
        'nama',
        'zona',
        'keterangan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function persediaan(): HasMany
    {
        return $this->hasMany(Persediaan::class, 'lokasi_penyimpanan_id');
    }

    public function bahanBakuDefault(): HasMany
    {
        return $this->hasMany(BahanBaku::class, 'lokasi_default_id');
    }
}
