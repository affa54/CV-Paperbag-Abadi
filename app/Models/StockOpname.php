<?php

namespace App\Models;

use App\Enums\StatusPengadaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $table = 'stock_opname';

    protected $fillable = [
        'nomor_opname',
        'tanggal_opname',
        'lokasi_penyimpanan_id',
        'status',
        'catatan',
        'dibuat_oleh',
        'disetujui_oleh',
        'disetujui_at',
        'catatan_persetujuan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_opname' => 'date',
            'status' => StatusPengadaan::class,
            'disetujui_at' => 'datetime',
        ];
    }

    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class, 'lokasi_penyimpanan_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function detailOpname(): HasMany
    {
        return $this->hasMany(DetailStockOpname::class, 'stock_opname_id');
    }
}
