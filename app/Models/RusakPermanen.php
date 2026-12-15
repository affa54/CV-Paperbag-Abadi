<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RusakPermanen extends Model
{
    protected $table = 'rusak_permanen';

    protected $fillable = [
        'nomor_rusak',
        'pemeriksaan_qc_id',
        'rework_id',
        'kategori_cacat_id',
        'qty_rusak',
        'alasan',
        'bukti_foto_path',
        'status',
        'diajukan_oleh',
        'diputuskan_oleh',
        'diputuskan_at',
        'catatan_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'qty_rusak' => 'integer',
            'diputuskan_at' => 'datetime',
        ];
    }

    public function pemeriksaanQc(): BelongsTo
    {
        return $this->belongsTo(PemeriksaanQc::class, 'pemeriksaan_qc_id');
    }

    public function rework(): BelongsTo
    {
        return $this->belongsTo(Rework::class, 'rework_id');
    }

    public function kategoriCacat(): BelongsTo
    {
        return $this->belongsTo(KategoriCacat::class, 'kategori_cacat_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}
