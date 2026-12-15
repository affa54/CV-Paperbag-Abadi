<?php

namespace App\Models;

use App\Enums\StatusQc;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PemeriksaanQc extends Model
{
    protected $table = 'pemeriksaan_qc';

    protected $fillable = [
        'nomor_pemeriksaan_qc',
        'pengajuan_qc_id',
        'staf_qc_id',
        'waktu_mulai',
        'waktu_selesai',
        'qty_diperiksa',
        'qty_lolos',
        'qty_gagal',
        'hasil',
        'catatan',
        'lampiran_foto_path',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'qty_diperiksa' => 'integer',
            'qty_lolos' => 'integer',
            'qty_gagal' => 'integer',
            'hasil' => StatusQc::class,
        ];
    }

    public function pengajuanQc(): BelongsTo
    {
        return $this->belongsTo(PengajuanQc::class, 'pengajuan_qc_id');
    }

    public function stafQc(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staf_qc_id');
    }

    public function detailCacat(): HasMany
    {
        return $this->hasMany(DetailCacatQc::class, 'pemeriksaan_qc_id');
    }

    public function rework(): HasMany
    {
        return $this->hasMany(Rework::class, 'pemeriksaan_qc_id');
    }

    public function rusakPermanen(): HasMany
    {
        return $this->hasMany(RusakPermanen::class, 'pemeriksaan_qc_id');
    }
}
