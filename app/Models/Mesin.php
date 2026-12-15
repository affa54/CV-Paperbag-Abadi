<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mesin extends Model
{
    protected $table = 'mesin';

    protected $fillable = [
        'kode_mesin',
        'nama',
        'jenis',
        'tahap_produksi_id',
        'kapasitas_per_jam',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas_per_jam' => 'integer',
        ];
    }

    public function tahapProduksi(): BelongsTo
    {
        return $this->belongsTo(TahapProduksi::class, 'tahap_produksi_id');
    }

    public function alokasiMesin(): HasMany
    {
        return $this->hasMany(AlokasiMesin::class, 'mesin_id');
    }
}
