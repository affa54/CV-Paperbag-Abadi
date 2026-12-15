<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembatalanPenjualan extends Model
{
    protected $table = 'pembatalan_penjualan';

    protected $fillable = [
        'nomor_pembatalan',
        'penjualan_id',
        'alasan',
        'perlu_konfirmasi_gudang',
        'status',
        'diajukan_oleh',
        'dikonfirmasi_oleh',
        'dikonfirmasi_at',
        'catatan_konfirmasi',
    ];

    protected function casts(): array
    {
        return [
            'perlu_konfirmasi_gudang' => 'boolean',
            'dikonfirmasi_at' => 'datetime',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function konfirmator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }
}
