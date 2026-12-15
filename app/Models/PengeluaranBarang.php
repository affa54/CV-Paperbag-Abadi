<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengeluaranBarang extends Model
{
    protected $table = 'pengeluaran_barang';

    protected $fillable = [
        'nomor_pengeluaran',
        'nomor_surat_jalan',
        'penyiapan_barang_id',
        'penjualan_id',
        'tanggal_keluar',
        'pihak_penerima_gudang',
        'supir_atau_kurir',
        'status',
        'catatan',
        'dikonfirmasi_oleh',
        'dikonfirmasi_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_keluar' => 'date',
            'dikonfirmasi_at' => 'datetime',
        ];
    }

    public function penyiapanBarang(): BelongsTo
    {
        return $this->belongsTo(PenyiapanBarang::class, 'penyiapan_barang_id');
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function konfirmator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }

    public function detailPengeluaran(): HasMany
    {
        return $this->hasMany(DetailPengeluaran::class, 'pengeluaran_barang_id');
    }

    public function pengiriman(): HasOne
    {
        return $this->hasOne(Pengiriman::class, 'pengeluaran_barang_id');
    }
}
