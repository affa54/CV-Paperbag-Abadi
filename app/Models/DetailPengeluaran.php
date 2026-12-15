<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPengeluaran extends Model
{
    protected $table = 'detail_pengeluaran';

    protected $fillable = [
        'pengeluaran_barang_id',
        'detail_penyiapan_id',
        'alokasi_stok_id',
        'persediaan_id',
        'qty_keluar',
    ];

    protected function casts(): array
    {
        return [
            'qty_keluar' => 'integer',
        ];
    }

    public function pengeluaranBarang(): BelongsTo
    {
        return $this->belongsTo(PengeluaranBarang::class, 'pengeluaran_barang_id');
    }

    public function detailPenyiapan(): BelongsTo
    {
        return $this->belongsTo(DetailPenyiapan::class, 'detail_penyiapan_id');
    }

    public function alokasiStok(): BelongsTo
    {
        return $this->belongsTo(AlokasiStok::class, 'alokasi_stok_id');
    }

    public function persediaan(): BelongsTo
    {
        return $this->belongsTo(Persediaan::class, 'persediaan_id');
    }
}
