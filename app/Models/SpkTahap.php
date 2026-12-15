<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpkTahap extends Model
{
    protected $table = 'spk_tahap';

    protected $fillable = [
        'spk_produksi_id',
        'tahap_produksi_id',
        'urutan',
        'nama_tahap_snapshot',
        'titik_qc_kode',
        'standar_qc_snapshot',
        'wajib_qc',
        'target_qty',
        'qty_lolos_qc',
        'status',
        'jadwal_mulai',
        'jadwal_selesai',
        'urutan_antrean',
        'jadwal_status',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'wajib_qc' => 'boolean',
            'target_qty' => 'integer',
            'qty_lolos_qc' => 'integer',
            'jadwal_mulai' => 'datetime',
            'jadwal_selesai' => 'datetime',
            'urutan_antrean' => 'integer',
        ];
    }

    public function spkProduksi(): BelongsTo
    {
        return $this->belongsTo(SpkProduksi::class, 'spk_produksi_id');
    }

    public function tahapProduksi(): BelongsTo
    {
        return $this->belongsTo(TahapProduksi::class, 'tahap_produksi_id');
    }

    public function penugasanOperator(): HasMany
    {
        return $this->hasMany(PenugasanOperator::class, 'spk_tahap_id');
    }

    public function alokasiMesin(): HasMany
    {
        return $this->hasMany(AlokasiMesin::class, 'spk_tahap_id');
    }

    public function batchProduksi(): HasMany
    {
        return $this->hasMany(BatchProduksi::class, 'spk_tahap_id');
    }

    public function progresProduksi(): HasMany
    {
        return $this->hasMany(ProgresProduksi::class, 'spk_tahap_id');
    }

    public function pengajuanQc(): HasMany
    {
        return $this->hasMany(PengajuanQc::class, 'spk_tahap_id');
    }

    public function rework(): HasMany
    {
        return $this->hasMany(Rework::class, 'spk_tahap_id');
    }
    public function sisaPekerjaan(): int
    {
        $previous = self::query()->where('spk_produksi_id', $this->spk_produksi_id)->where('urutan', '<', $this->urutan)
            ->where('wajib_qc', true)->orderByDesc('urutan')->first();
        $limit = $previous?->qty_lolos_qc ?? $this->target_qty;

        return max(0, $limit - $this->progresProduksi()->sum('qty_selesai'));
    }

    public function siapQc(User $operator): int
    {
        $done = $this->progresProduksi()->where('operator_id', $operator->id)->sum('qty_selesai');
        $submitted = $this->pengajuanQc()->where('jenis_pengajuan','awal')->where('diajukan_oleh', $operator->id)->sum('qty_diajukan');

        return max(0, $done - $submitted);
    }
}
