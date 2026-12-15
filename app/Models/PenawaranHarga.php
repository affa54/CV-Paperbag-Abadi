<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenawaranHarga extends Model
{
    protected $table = 'penawaran_harga';

    protected $fillable = [
        'nomor_penawaran', 'bukti_harga_path',
        'penjualan_id',
        'revisi_custom_id',
        'tanggal_penawaran',
        'berlaku_sampai',
        'total_penawaran',
        'status',
        'catatan',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penawaran' => 'date',
            'berlaku_sampai' => 'date',
            'total_penawaran' => 'decimal:2',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function revisiCustom(): BelongsTo
    {
        return $this->belongsTo(RevisiCustom::class, 'revisi_custom_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
