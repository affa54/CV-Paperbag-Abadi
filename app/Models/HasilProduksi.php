<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HasilProduksi extends Model
{
    protected $table = 'hasil_produksi';

    protected $fillable = [
        'spk_produksi_id',
        'batch_produksi_id',
        'pemeriksaan_qc_id',
        'qty_hasil_baik',
        'qty_sudah_diserahkan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'qty_hasil_baik' => 'integer',
            'qty_sudah_diserahkan' => 'integer',
        ];
    }

    public function spkProduksi(): BelongsTo
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_produksi_id');
    }

    public function batchProduksi(): BelongsTo
    {
        return $this->belongsTo(BatchProduksi::class, 'batch_produksi_id');
    }

    public function pemeriksaanQc(): BelongsTo
    {
        return $this->belongsTo(PemeriksaanQc::class, 'pemeriksaan_qc_id');
    }

    public function detailSerahTerima(): HasMany
    {
        return $this->hasMany(DetailSerahTerimaProduksi::class, 'hasil_produksi_id');
    }
}
