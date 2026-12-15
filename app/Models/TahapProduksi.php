<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahapProduksi extends Model
{
    protected $table = 'tahap_produksi';

    protected $fillable = [
        'kode_tahap',
        'nama',
        'urutan_default',
        'titik_qc_kode',
        'standar_qc_default',
        'wajib_default',
        'membutuhkan_cetak',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'urutan_default' => 'integer',
            'wajib_default' => 'boolean',
            'membutuhkan_cetak' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function spkTahap(): HasMany
    {
        return $this->hasMany(SpkTahap::class, 'tahap_produksi_id');
    }

    public function mesin(): HasMany
    {
        return $this->hasMany(Mesin::class, 'tahap_produksi_id');
    }
}
