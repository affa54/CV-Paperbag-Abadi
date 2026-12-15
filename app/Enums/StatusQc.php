<?php

namespace App\Enums;

enum StatusQc: string
{
    case MENUNGGU_QC = 'menunggu_qc';
    case SEDANG_DIPERIKSA = 'sedang_diperiksa';
    case SELESAI = 'selesai';
    case LOLOS_SEMUA = 'lolos_semua';
    case LOLOS_SEBAGIAN = 'lolos_sebagian';
    case GAGAL_SEMUA = 'gagal_semua';

    public function label(): string
    {
        return match ($this) {
            self::MENUNGGU_QC => 'Menunggu QC',
            self::SEDANG_DIPERIKSA => 'Sedang Diperiksa',
            self::SELESAI => 'Selesai',
            self::LOLOS_SEMUA => 'Lolos Semua',
            self::LOLOS_SEBAGIAN => 'Lolos Sebagian',
            self::GAGAL_SEMUA => 'Gagal Semua',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::MENUNGGU_QC => 'yellow',
            self::SEDANG_DIPERIKSA => 'purple',
            self::SELESAI, self::LOLOS_SEMUA => 'green',
            self::LOLOS_SEBAGIAN => 'yellow',
            self::GAGAL_SEMUA => 'red',
        };
    }
}
