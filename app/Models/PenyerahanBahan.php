<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenyerahanBahan extends Model
{
    protected $table = 'penyerahan_bahan';

    protected $fillable = [
        'nomor_penyerahan',
        'permintaan_bahan_id',
        'tanggal_penyerahan',
        'status',
        'diterima_oleh_nama',
        'catatan',
        'diserahkan_oleh',
        'dikonfirmasi_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penyerahan' => 'date',
            'dikonfirmasi_at' => 'datetime',
        ];
    }

    public function permintaanBahan(): BelongsTo
    {
        return $this->belongsTo(PermintaanBahan::class, 'permintaan_bahan_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diserahkan_oleh');
    }

    public function detailPenyerahan(): HasMany
    {
        return $this->hasMany(DetailPenyerahanBahan::class, 'penyerahan_bahan_id');
    }
}
