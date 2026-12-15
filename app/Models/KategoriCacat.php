<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriCacat extends Model
{
    protected $table = 'kategori_cacat';

    protected $fillable = [
        'kode_cacat',
        'nama',
        'tingkat_keparahan',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function detailCacatQc(): HasMany
    {
        return $this->hasMany(DetailCacatQc::class, 'kategori_cacat_id');
    }

    public function rusakPermanen(): HasMany
    {
        return $this->hasMany(RusakPermanen::class, 'kategori_cacat_id');
    }
}
