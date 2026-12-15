<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlokasiMesin extends Model
{
    protected $table = 'alokasi_mesin';

    protected $fillable = [
        'spk_tahap_id',
        'mesin_id',
        'mulai',
        'selesai',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'mulai' => 'datetime',
            'selesai' => 'datetime',
        ];
    }

    public function spkTahap(): BelongsTo
    {
        return $this->belongsTo(SpkTahap::class, 'spk_tahap_id');
    }

    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class, 'mesin_id');
    }
}
