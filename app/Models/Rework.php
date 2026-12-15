<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rework extends Model
{
    protected $table = 'rework';

    protected $fillable = [
        'nomor_rework',
        'pemeriksaan_qc_id',
        'spk_tahap_id',
        'batch_produksi_id',
        'qty_gagal_awal',
        'qty_diperbaiki',
        'instruksi_perbaikan',
        'tindakan_perbaikan',
        'ditugaskan_ke',
        'waktu_mulai',
        'waktu_selesai',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'qty_gagal_awal' => 'integer',
            'qty_diperbaiki' => 'integer',
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function pemeriksaanQc(): BelongsTo
    {
        return $this->belongsTo(PemeriksaanQc::class, 'pemeriksaan_qc_id');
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
        return $this->belongsTo(User::class, 'ditugaskan_ke');
    }

    public function pengajuanQcUlang(): HasMany
    {
        return $this->hasMany(PengajuanQc::class, 'rework_id');
    }
    public function sisaPerbaikan(): int
    {
        return $this->qty_gagal_awal - $this->qty_diperbaiki - $this->pemeriksaanQc->rusakPermanen()->where('status','disetujui')->sum('qty_rusak');
    }
}
