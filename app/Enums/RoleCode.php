<?php

namespace App\Enums;

enum RoleCode: string
{
    case PIMPINAN = 'pimpinan';
    case ASISTEN_PIMPINAN = 'asisten_pimpinan';
    case ADMIN_PENJUALAN = 'admin_penjualan';
    case KEPALA_PRODUKSI = 'kepala_produksi';
    case OPERATOR_PRODUKSI = 'operator_produksi';
    case STAF_QC = 'staf_qc';
    case KEPALA_GUDANG = 'kepala_gudang';
    case PETUGAS_GUDANG = 'petugas_gudang';

    public function label(): string
    {
        return match ($this) {
            self::PIMPINAN => 'Pimpinan',
            self::ASISTEN_PIMPINAN => 'Asisten Pimpinan',
            self::ADMIN_PENJUALAN => 'Admin Penjualan',
            self::KEPALA_PRODUKSI => 'Kepala Produksi',
            self::OPERATOR_PRODUKSI => 'Operator Produksi',
            self::STAF_QC => 'Staf QC',
            self::KEPALA_GUDANG => 'Kepala Gudang',
            self::PETUGAS_GUDANG => 'Petugas Gudang',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::PIMPINAN => 'dashboard.pimpinan',
            self::ASISTEN_PIMPINAN => 'dashboard.asisten-pimpinan',
            self::ADMIN_PENJUALAN => 'dashboard.penjualan',
            self::KEPALA_PRODUKSI => 'dashboard.produksi',
            self::OPERATOR_PRODUKSI => 'dashboard.operator',
            self::STAF_QC => 'dashboard.qc',
            self::KEPALA_GUDANG => 'dashboard.gudang',
            self::PETUGAS_GUDANG => 'dashboard.petugas-gudang',
        };
    }

    public function divisiKode(): string
    {
        return match ($this) {
            self::PIMPINAN, self::ASISTEN_PIMPINAN => 'MANAJEMEN',
            self::ADMIN_PENJUALAN => 'PENJUALAN',
            self::KEPALA_PRODUKSI, self::OPERATOR_PRODUKSI, self::STAF_QC => 'PRODUKSI',
            self::KEPALA_GUDANG, self::PETUGAS_GUDANG => 'GUDANG',
        };
    }

    public function deskripsi(): string
    {
        return match ($this) {
            self::PIMPINAN => 'Pemantauan kinerja strategis dan laporan lintas divisi (hanya baca).',
            self::ASISTEN_PIMPINAN => 'Penetapan harga & tarif, persetujuan PR & penyesuaian stok, verifikasi pembayaran, dan pengelolaan akun pegawai.',
            self::ADMIN_PENJUALAN => 'Pengelolaan pelanggan, transaksi Ready Stock & Custom, penawaran, desain, pembayaran, dan pemantauan pengiriman.',
            self::KEPALA_PRODUKSI => 'Validasi kebutuhan produksi custom, penerbitan SPK, penjadwalan, BOM, permintaan bahan, penugasan operator, dan penutupan SPK.',
            self::OPERATOR_PRODUKSI => 'Eksekusi pekerjaan sesuai penugasan, pencatatan progres, rework, pengajuan QC, dan serah terima hasil produksi.',
            self::STAF_QC => 'Pemeriksaan kualitas independen per tahap, pencatatan cacat, QC ulang, dan pengajuan keputusan rusak permanen.',
            self::KEPALA_GUDANG => 'Pengelolaan master bahan & supplier, stock opname, pengajuan penyesuaian stok, PR, PO, dan persetujuan pembatalan.',
            self::PETUGAS_GUDANG => 'Penyerahan bahan produksi, penerimaan hasil produksi, picking, packing, dispatch, surat jalan, dan inbound QC supplier.',
        };
    }
}
