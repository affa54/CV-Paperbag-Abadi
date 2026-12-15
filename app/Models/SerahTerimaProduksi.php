<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SerahTerimaProduksi extends Model
{
    protected $table = 'serah_terima_produksi';

    protected $fillable = [
        'nomor_serah_terima',
        'spk_produksi_id',
        'tanggal_pengajuan',
        'status',
        'catatan_produksi',
        'catatan_gudang',
        'diajukan_oleh',
        'diterima_oleh',
        'diterima_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'diterima_at' => 'datetime',
        ];
    }

    public function spkProduksi(): BelongsTo
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_produksi_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function detailSerahTerima(): HasMany
    {
        return $this->hasMany(DetailSerahTerimaProduksi::class, 'serah_terima_produksi_id');
    }
}
