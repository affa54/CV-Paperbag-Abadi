<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailCacatQc extends Model
{
    protected $table = 'detail_cacat_qc';

    protected $fillable = [
        'pemeriksaan_qc_id',
        'kategori_cacat_id',
        'qty_cacat',
        'dugaan_penyebab',
        'tindakan_disarankan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'qty_cacat' => 'integer',
        ];
    }

    public function pemeriksaanQc(): BelongsTo
    {
        return $this->belongsTo(PemeriksaanQc::class, 'pemeriksaan_qc_id');
    }

    public function kategoriCacat(): BelongsTo
    {
        return $this->belongsTo(KategoriCacat::class, 'kategori_cacat_id');
    }
}
