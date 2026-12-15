<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengembalianBahan extends Model
{
    protected $table = 'pengembalian_bahan';

    protected $fillable = [
        'nomor_pengembalian',
        'spk_produksi_id',
        'penyerahan_bahan_id',
        'status',
        'catatan_pengajuan',
        'catatan_gudang',
        'diajukan_oleh',
        'dikonfirmasi_oleh',
        'dikonfirmasi_at',
    ];

    protected function casts(): array
    {
        return [
            'dikonfirmasi_at' => 'datetime',
        ];
    }

    public function spkProduksi(): BelongsTo
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_produksi_id');
    }

    public function penyerahanBahan(): BelongsTo
    {
        return $this->belongsTo(PenyerahanBahan::class, 'penyerahan_bahan_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function konfirmator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }

    public function detailPengembalian(): HasMany
    {
        return $this->hasMany(DetailPengembalianBahan::class, 'pengembalian_bahan_id');
    }
}
