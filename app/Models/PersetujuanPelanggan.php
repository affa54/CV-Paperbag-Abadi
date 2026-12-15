<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersetujuanPelanggan extends Model
{
    protected $table = 'persetujuan_pelanggan';

    protected $fillable = [
        'penjualan_id',
        'revisi_custom_id',
        'desain_custom_id',
        'penawaran_harga_id',
        'kanal_persetujuan',
        'disetujui_pada',
        'bukti_path',
        'catatan',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'disetujui_pada' => 'datetime',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function revisiCustom(): BelongsTo
    {
        return $this->belongsTo(RevisiCustom::class, 'revisi_custom_id');
    }

    public function desainCustom(): BelongsTo
    {
        return $this->belongsTo(DesainCustom::class, 'desain_custom_id');
    }

    public function penawaranHarga(): BelongsTo
    {
        return $this->belongsTo(PenawaranHarga::class, 'penawaran_harga_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
