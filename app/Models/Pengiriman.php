<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengiriman extends Model
{
    protected $table = 'pengiriman';

    protected $fillable = [
        'nomor_pengiriman',
        'penjualan_id',
        'pengeluaran_barang_id',
        'metode_penyerahan',
        'pihak_pengirim',
        'nomor_resi',
        'tanggal_kirim',
        'status',
        'tanggal_diterima',
        'nama_penerima',
        'bukti_penerimaan_path',
        'catatan',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kirim' => 'date',
            'tanggal_diterima' => 'datetime',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function pengeluaranBarang(): BelongsTo
    {
        return $this->belongsTo(PengeluaranBarang::class, 'pengeluaran_barang_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
