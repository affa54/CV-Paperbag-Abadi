<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarifCustom extends Model
{
    protected $table = 'tarif_custom';

    protected $fillable = [
        'opsi_custom_id',
        'tipe_tarif',
        'min_qty',
        'max_qty',
        'nominal',
        'berlaku_mulai',
        'berlaku_sampai',
        'is_active',
        'catatan',
        'ditetapkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'min_qty' => 'integer',
            'max_qty' => 'integer',
            'nominal' => 'decimal:2',
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function opsiCustom(): BelongsTo
    {
        return $this->belongsTo(OpsiCustom::class, 'opsi_custom_id');
    }

    public function ditetapkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }
}
