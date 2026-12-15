<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BomProduksi extends Model
{
    protected $table = 'bom_produksi';

    protected $fillable = [
        'spk_produksi_id',
        'versi',
        'is_aktif',
        'catatan',
        'ditetapkan_oleh',
        'ditetapkan_at',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'is_aktif' => 'boolean',
            'ditetapkan_at' => 'datetime',
        ];
    }

    public function spkProduksi(): BelongsTo
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_produksi_id');
    }

    public function penetap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }

    public function detailBom(): HasMany
    {
        return $this->hasMany(DetailBom::class, 'bom_produksi_id');
    }
}
