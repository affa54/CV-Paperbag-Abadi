<?php

namespace App\Models;

use App\Enums\JenisMutasiStok;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MutasiStok extends Model
{
    public $timestamps = false;

    protected $table = 'mutasi_stok';

    protected $fillable = [
        'persediaan_id',
        'item_persediaan_id',
        'lokasi_penyimpanan_id',
        'jenis_mutasi',
        'kuantitas',
        'saldo_fisik_sebelum',
        'saldo_fisik_sesudah',
        'saldo_layak_sebelum',
        'saldo_layak_sesudah',
        'saldo_karantina_sebelum',
        'saldo_karantina_sesudah',
        'dokumen_sumber_type',
        'dokumen_sumber_id',
        'nomor_dokumen_sumber',
        'keterangan',
        'dilakukan_oleh',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'jenis_mutasi' => JenisMutasiStok::class,
            'kuantitas' => 'decimal:4',
            'saldo_fisik_sebelum' => 'decimal:4',
            'saldo_fisik_sesudah' => 'decimal:4',
            'saldo_layak_sebelum' => 'decimal:4',
            'saldo_layak_sesudah' => 'decimal:4',
            'saldo_karantina_sebelum' => 'decimal:4',
            'saldo_karantina_sesudah' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }

    public function persediaan(): BelongsTo
    {
        return $this->belongsTo(Persediaan::class, 'persediaan_id');
    }

    public function itemPersediaan(): BelongsTo
    {
        return $this->belongsTo(ItemPersediaan::class, 'item_persediaan_id');
    }

    public function lokasiPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(LokasiPenyimpanan::class, 'lokasi_penyimpanan_id');
    }

    public function dokumenSumber(): MorphTo
    {
        return $this->morphTo();
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dilakukan_oleh');
    }
}
