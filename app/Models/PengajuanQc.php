<?php

namespace App\Models;

use App\Enums\StatusQc;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanQc extends Model
{
    protected $table = 'pengajuan_qc';

    protected $fillable = [
        'nomor_pengajuan_qc',
        'spk_produksi_id',
        'spk_tahap_id',
        'batch_produksi_id',
        'rework_id',
        'jenis_pengajuan',
        'qty_diajukan',
        'waktu_pengajuan',
        'catatan',
        'status',
        'diajukan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'qty_diajukan' => 'integer',
            'waktu_pengajuan' => 'datetime',
            'status' => StatusQc::class,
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

    public function batchProduksi(): BelongsTo
    {
        return $this->belongsTo(BatchProduksi::class, 'batch_produksi_id');
    }

    public function rework(): BelongsTo
    {
        return $this->belongsTo(Rework::class, 'rework_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemeriksaanQc(): HasMany
    {
        return $this->hasMany(PemeriksaanQc::class, 'pengajuan_qc_id');
    }
}
