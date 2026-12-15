<?php

namespace App\Enums;

enum StatusPengadaan: string
{
    case DRAF = 'draf';
    case MENUNGGU_PERSETUJUAN = 'menunggu_persetujuan';
    case DISETUJUI_SEBAGIAN = 'disetujui_sebagian';
    case DISETUJUI = 'disetujui';
    case DITOLAK = 'ditolak';
    case DITERBITKAN = 'diterbitkan';
    case DITERIMA_SEBAGIAN = 'diterima_sebagian';
    case SELESAI_TERIMA = 'selesai_terima';
    case MENUNGGU_KLAIM = 'menunggu_klaim';
    case DITUTUP = 'ditutup';

    public function label(): string
    {
        return match ($this) {
            self::DRAF => 'Draf',
            self::MENUNGGU_PERSETUJUAN => 'Menunggu Persetujuan',
            self::DISETUJUI_SEBAGIAN => 'Disetujui Sebagian',
            self::DISETUJUI => 'Disetujui',
            self::DITOLAK => 'Ditolak',
            self::DITERBITKAN => 'Diterbitkan',
            self::DITERIMA_SEBAGIAN => 'Diterima Sebagian',
            self::SELESAI_TERIMA => 'Selesai Diterima',
            self::MENUNGGU_KLAIM => 'Menunggu Klaim',
            self::DITUTUP => 'Ditutup',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::DRAF => 'gray',
            self::MENUNGGU_PERSETUJUAN, self::DISETUJUI_SEBAGIAN, self::MENUNGGU_KLAIM => 'yellow',
            self::DITERBITKAN, self::DITERIMA_SEBAGIAN => 'blue',
            self::DISETUJUI, self::SELESAI_TERIMA, self::DITUTUP => 'green',
            self::DITOLAK => 'red',
        };
    }
}
