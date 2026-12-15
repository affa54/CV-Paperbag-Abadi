<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailBiayaCustom extends Model
{
    protected $table = 'detail_biaya_custom';

    protected $fillable = [
        'revisi_custom_id',
        'opsi_custom_id',
        'tarif_custom_id',
        'kategori_snapshot',
        'nama_opsi_snapshot',
        'tipe_tarif_snapshot',
        'nominal_snapshot',
        'jumlah_pengali',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'nominal_snapshot' => 'decimal:2',
            'jumlah_pengali' => 'integer',
            'subtotal' => 'decimal:2',
        ];
    }

    public function revisiCustom(): BelongsTo
    {
        return $this->belongsTo(RevisiCustom::class, 'revisi_custom_id');
    }

    public function opsiCustom(): BelongsTo
    {
        return $this->belongsTo(OpsiCustom::class, 'opsi_custom_id');
    }

    public function tarifCustom(): BelongsTo
    {
        return $this->belongsTo(TarifCustom::class, 'tarif_custom_id');
    }
}
