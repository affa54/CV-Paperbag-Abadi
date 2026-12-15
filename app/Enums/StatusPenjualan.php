<?php

namespace App\Enums;

enum StatusPenjualan: string
{
    case DRAF = 'draf';
    case MENUNGGU_PERSETUJUAN_PELANGGAN = 'menunggu_persetujuan_pelanggan';
    case DISAHKAN = 'disahkan';
    case DIPROSES_GUDANG = 'diproses_gudang';
    case DALAM_PRODUKSI = 'dalam_produksi';
    case SIAP_DIKIRIM = 'siap_dikirim';
    case DIKIRIM = 'dikirim';
    case SIAP_DIAMBIL = 'siap_diambil';
    case SELESAI = 'selesai';
    case MENUNGGU_PEMBATALAN = 'menunggu_pembatalan';
    case DIBATALKAN = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::DRAF => 'Draf',
            self::MENUNGGU_PERSETUJUAN_PELANGGAN => 'Menunggu Persetujuan',
            self::DISAHKAN => 'Disahkan',
            self::DIPROSES_GUDANG => 'Diproses Gudang',
            self::DALAM_PRODUKSI => 'Dalam Produksi',
            self::SIAP_DIKIRIM => 'Siap Dikirim',
            self::DIKIRIM => 'Dikirim',
            self::SIAP_DIAMBIL => 'Siap Diambil',
            self::SELESAI => 'Selesai',
            self::MENUNGGU_PEMBATALAN => 'Menunggu Pembatalan',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::DRAF => 'gray',
            self::MENUNGGU_PERSETUJUAN_PELANGGAN, self::MENUNGGU_PEMBATALAN => 'yellow',
            self::DISAHKAN, self::DIPROSES_GUDANG, self::DALAM_PRODUKSI, self::SIAP_DIKIRIM, self::DIKIRIM, self::SIAP_DIAMBIL => 'blue',
            self::SELESAI => 'green',
            self::DIBATALKAN => 'red',
        };
    }
}
