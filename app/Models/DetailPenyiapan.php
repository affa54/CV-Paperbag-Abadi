<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenyiapan extends Model
{
    protected $table = 'detail_penyiapan';

    protected $fillable = [
        'penyiapan_barang_id',
        'detail_penjualan_id',
        'alokasi_stok_id',
        'persediaan_id',
        'qty_diperlukan',
        'qty_diambil',
        'qty_dikemas',
        'checklist_picking',
        'checklist_packing',
        'kondisi_kemasan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'qty_diperlukan' => 'integer',
            'qty_diambil' => 'integer',
            'qty_dikemas' => 'integer',
            'checklist_picking' => 'boolean',
            'checklist_packing' => 'boolean',
        ];
    }

    public function penyiapanBarang(): BelongsTo
    {
        return $this->belongsTo(PenyiapanBarang::class, 'penyiapan_barang_id');
    }

    public function detailPenjualan(): BelongsTo
    {
        return $this->belongsTo(DetailPenjualan::class, 'detail_penjualan_id');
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
