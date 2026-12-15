<?php

namespace App\Enums;

enum StatusSpk: string
{
    case DRAF = 'draf';
    case DIJADWALKAN = 'dijadwalkan';
    case BERJALAN = 'berjalan';
    case PEMERIKSAAN_QC = 'pemeriksaan_qc';
    case MENUNGGU_SERAH_TERIMA = 'menunggu_serah_terima';
    case DISERAHKAN = 'diserahkan';
    case DITUTUP = 'ditutup';

    public function label(): string
    {
        return match ($this) {
            self::DRAF => 'Draf',
            self::DIJADWALKAN => 'Dijadwalkan',
            self::BERJALAN => 'Berjalan',
            self::PEMERIKSAAN_QC => 'Pemeriksaan QC',
            self::MENUNGGU_SERAH_TERIMA => 'Menunggu Serah Terima',
            self::DISERAHKAN => 'Diserahkan ke Gudang',
            self::DITUTUP => 'Ditutup',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::DRAF => 'gray',
            self::DIJADWALKAN, self::MENUNGGU_SERAH_TERIMA => 'yellow',
            self::BERJALAN => 'blue',
            self::PEMERIKSAAN_QC => 'purple',
            self::DISERAHKAN, self::DITUTUP => 'green',
        };
    }
}
