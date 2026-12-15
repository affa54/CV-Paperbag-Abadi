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
        'nama_tahap_snapshot', 'jumlah_tenaga_kerja', 'alasan_tanpa_qc',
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

    public function batasPekerjaan(): int
    {
        $previous = $this->spkProduksi->tahapan->where('urutan', '<', $this->urutan)->sortByDesc('urutan')->first();
        $ready = $previous ? ($previous->wajib_qc ? $previous->qty_lolos_qc : $previous->progresProduksi->sum('qty_selesai')) : $this->target_qty;

        return min($this->target_qty, $ready, $this->spkProduksi->kapasitasBahan());
    }

    public function sisaPekerjaan(): int
    {
        return max(0, $this->batasPekerjaan() - $this->progresProduksi->sum('qty_selesai'));
    }

    public function siapQc(User $operator): int
    {
        $done = $this->progresProduksi()->where('operator_id', $operator->id)->sum('qty_selesai');
        $submitted = $this->pengajuanQc()->where('jenis_pengajuan', 'awal')->where('diajukan_oleh', $operator->id)->sum('qty_diajukan');

        return max(0, $done - $submitted);
    }
}
