<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenugasanOperator extends Model
{
    protected $table = 'penugasan_operator';

    protected $fillable = [
        'spk_tahap_id',
        'operator_id',
        'catatan_tugas',
        'status',
        'ditugaskan_oleh',
        'ditugaskan_at',
    ];

    protected function casts(): array
    {
        return [
            'ditugaskan_at' => 'datetime',
        ];
    }

    public function spkTahap(): BelongsTo
    {
        return $this->belongsTo(SpkTahap::class, 'spk_tahap_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function pemberiTugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditugaskan_oleh');
    }
}
