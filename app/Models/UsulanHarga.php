<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsulanHarga extends Model
{
    protected $table = 'usulan_harga';

    protected $fillable = ['jenis', 'rincian', 'dicatat_oleh'];

    protected function casts(): array
    {
        return ['rincian' => 'array', 'diputuskan_at' => 'datetime'];
    }

    public function pencatat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function pemutus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}
