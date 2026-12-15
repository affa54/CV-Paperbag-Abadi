<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailSerahTerimaProduksi extends Model
{
    protected $table = 'detail_serah_terima_produksi';

    protected $fillable = [
        'serah_terima_produksi_id',
        'hasil_produksi_id',
        'lokasi_penyimpanan_id',
        'qty_diajukan',
        'qty_diterima',
        'qty_selisih',
    ];

    protected function casts(): array
    {
        return [
            'qty_diajukan' => 'integer',
            'qty_diterima' => 'integer',
            'qty_selisih' => 'integer',
        ];
    }

    public function serahTerima(): BelongsTo
    {
        return $this->belongsTo(SerahTerimaProduksi::class, 'serah_terima_produksi_id');
    }

    public function hasilProduksi(): BelongsTo
    {
        return $this->belongsTo(HasilProduksi::class, 'hasil_produksi_id');
    }

    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class, 'lokasi_penyimpanan_id');
    }
}
