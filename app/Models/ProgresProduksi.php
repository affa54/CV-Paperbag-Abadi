<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgresProduksi extends Model
{
    protected $table = 'progres_produksi';

    protected $fillable = [
        'spk_tahap_id',
        'batch_produksi_id',
        'operator_id',
        'waktu_mulai',
        'waktu_selesai',
        'qty_dikerjakan',
        'qty_selesai',
        'hambatan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'qty_dikerjakan' => 'integer',
            'qty_selesai' => 'integer',
        ];
    }

    public function spkTahap(): BelongsTo
    {
        return $this->belongsTo(SpkTahap::class, 'spk_tahap_id');
    }

    public function batchProduksi(): BelongsTo
    {
        return $this->belongsTo(BatchProduksi::class, 'batch_produksi_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
