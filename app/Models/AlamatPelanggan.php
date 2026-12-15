<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlamatPelanggan extends Model
{
    protected $table = 'alamat_pelanggan';

    protected $fillable = [
        'pelanggan_id',
        'label_alamat',
        'nama_penerima',
        'no_telepon',
        'alamat_lengkap',
        'kota',
        'kode_pos',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function tujuan(): string
    {
        $address = $this->alamat_lengkap;
        foreach ([$this->kota, $this->kode_pos] as $part) {
            if ($part && ! str_contains(mb_strtolower($address), mb_strtolower($part))) {
                $address .= ', '.$part;
            }
        }

        return $address;
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function penjualan(): HasMany
    {
        return $this->hasMany(Penjualan::class, 'alamat_pelanggan_id');
    }
}
