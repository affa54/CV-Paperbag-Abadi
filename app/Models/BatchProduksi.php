<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BatchProduksi extends Model
{
    protected $table = 'batch_produksi';

    protected $fillable = [
        'kode_batch',
        'spk_produksi_id',
        'spk_tahap_id',
        'operator_id',
        'qty_batch',
        'status',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'qty_batch' => 'integer',
        ];
    }

    public function spkProduksi(): BelongsTo
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_produksi_id');
    }

    public function spkTahap(): BelongsTo
    {
        return $this->belongsTo(SpkTahap::class, 'spk_tahap_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function pengajuanQc(): HasMany
    {
        return $this->hasMany(PengajuanQc::class, 'batch_produksi_id');
    }
}
