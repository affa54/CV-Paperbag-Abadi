<?php

namespace App\Enums;

enum JenisMutasiStok: string
{
    case MASUK = 'masuk';
    case KELUAR = 'keluar';
    case ALOKASI = 'alokasi';
    case LEPAS_ALOKASI = 'lepas_alokasi';
    case KARANTINA_MASUK = 'karantina_masuk';
    case KARANTINA_KELUAR = 'karantina_keluar';
    case PENYESUAIAN_TAMBAH = 'penyesuaian_tambah';
    case PENYESUAIAN_KURANG = 'penyesuaian_kurang';

    public function label(): string
    {
        return match ($this) {
            self::MASUK => 'Stok Masuk',
            self::KELUAR => 'Stok Keluar',
            self::ALOKASI => 'Alokasi Penjualan',
            self::LEPAS_ALOKASI => 'Pelepasan Alokasi',
            self::KARANTINA_MASUK => 'Masuk Karantina',
            self::KARANTINA_KELUAR => 'Keluar Karantina',
            self::PENYESUAIAN_TAMBAH => 'Penyesuaian Tambah',
            self::PENYESUAIAN_KURANG => 'Penyesuaian Kurang',
        };
    }
}
