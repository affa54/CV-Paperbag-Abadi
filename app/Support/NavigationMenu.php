<?php

namespace App\Support;

use App\Enums\RoleCode;
use App\Models\User;

class NavigationMenu
{
    /**
     * Mengembalikan susunan menu sidebar dinamis berdasarkan role pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(?User $user): array
    {
        if (! $user || ! $user->roleCode()) {
            return [];
        }

        return match ($user->roleCode()) {
            RoleCode::PIMPINAN => [
                [
                    'section' => 'Pimpinan',
                    'items' => [
                        ['label' => 'Ringkasan Kinerja', 'icon' => 'layout-dashboard', 'route' => 'dashboard.pimpinan', 'active' => 'dashboard.pimpinan'],
                        ['label' => 'Harga & Tarif Custom', 'icon' => 'tags', 'route' => 'penjualan.harga.index', 'active' => 'penjualan.harga.*'],
                        ['label' => 'Transaksi Penjualan', 'icon' => 'receipt', 'route' => 'penjualan.index', 'active' => 'penjualan.*'],
                        ['label' => 'SPK Produksi', 'icon' => 'factory', 'route' => 'produksi.spk.index', 'active' => 'produksi.spk.*'],
                        ['label' => 'Persediaan Gudang', 'icon' => 'warehouse', 'route' => 'gudang.persediaan.index', 'active' => 'gudang.persediaan.*'],
                        ['label' => 'Laporan Penjualan', 'icon' => 'trending-up', 'route' => 'laporan.penjualan', 'active' => 'laporan.penjualan'],
                        ['label' => 'Laporan Produksi & QC', 'icon' => 'clipboard-check', 'route' => 'laporan.produksi', 'active' => 'laporan.produksi'],
                        ['label' => 'Laporan Gudang & Stok', 'icon' => 'bar-chart-3', 'route' => 'laporan.gudang', 'active' => 'laporan.gudang'],
                    ],
                ],
            ],

            RoleCode::ASISTEN_PIMPINAN => [
                [
                    'section' => 'Asisten Pimpinan',
                    'items' => [
                        ['label' => 'Ringkasan Keputusan', 'icon' => 'layout-dashboard', 'route' => 'dashboard.asisten-pimpinan', 'active' => 'dashboard.asisten-pimpinan'],
                        ['label' => 'Persetujuan PR', 'icon' => 'clipboard-check', 'route' => 'gudang.pr.index', 'active' => 'gudang.pr.*'],
                        ['label' => 'Penyesuaian Stok', 'icon' => 'scale', 'route' => 'gudang.opname.index', 'active' => 'gudang.opname.*'],
                        ['label' => 'Verifikasi Pembayaran', 'icon' => 'badge-check', 'route' => 'penjualan.index', 'active' => 'penjualan.index|penjualan.show'],
                        ['label' => 'Harga & Tarif Custom', 'icon' => 'tags', 'route' => 'penjualan.harga.index', 'active' => 'penjualan.harga.*'],
                        ['label' => 'Katalog Produk', 'icon' => 'shopping-bag', 'route' => 'master.produk.index', 'active' => 'master.produk.*'],
                        ['label' => 'Akun Pegawai', 'icon' => 'users', 'route' => 'master.users.index', 'active' => 'master.users.*'],
                    ],
                ],
            ],

            RoleCode::ADMIN_PENJUALAN => [
                [
                    'section' => 'Penjualan',
                    'items' => [
                        ['label' => 'Ringkasan Penjualan', 'icon' => 'layout-dashboard', 'route' => 'dashboard.penjualan', 'active' => 'dashboard.penjualan'],
                        ['label' => 'Pelanggan', 'icon' => 'users', 'route' => 'master.pelanggan.index', 'active' => 'master.pelanggan.*'],
                        ['label' => 'Katalog Produk', 'icon' => 'shopping-bag', 'route' => 'master.produk.index', 'active' => 'master.produk.*'],
                        ['label' => 'Transaksi Penjualan', 'icon' => 'receipt', 'route' => 'penjualan.index', 'active' => 'penjualan.index|penjualan.show'],
                        ['label' => 'Buat Ready Stock', 'icon' => 'shopping-cart', 'route' => 'penjualan.ready-stock.create', 'active' => 'penjualan.ready-stock.*'],
                        ['label' => 'Buat Pesanan Custom', 'icon' => 'sparkles', 'route' => 'penjualan.custom.create', 'active' => 'penjualan.custom.*'],
                        ['label' => 'Laporan Penjualan', 'icon' => 'bar-chart-3', 'route' => 'laporan.penjualan', 'active' => 'laporan.penjualan'],
                    ],
                ],
            ],

            RoleCode::KEPALA_PRODUKSI => [
                [
                    'section' => 'Kepala Produksi',
                    'items' => [
                        ['label' => 'Ringkasan Produksi', 'icon' => 'layout-dashboard', 'route' => 'dashboard.produksi', 'active' => 'dashboard.produksi'],
                        ['label' => 'Permintaan Custom', 'icon' => 'inbox', 'route' => 'produksi.permintaan.index', 'active' => 'produksi.permintaan.*'],
                        ['label' => 'SPK Produksi & RESTOCK', 'icon' => 'clipboard-list', 'route' => 'produksi.spk.index', 'active' => 'produksi.spk.*'],
                        ['label' => 'Rekomendasi RESTOCK', 'icon' => 'refresh-cw', 'route' => 'gudang.rekomendasi.index', 'active' => 'gudang.rekomendasi.*'],
                        ['label' => 'Pemantauan QC', 'icon' => 'search-check', 'route' => 'qc.index', 'active' => 'qc.index|qc.show'],
                        ['label' => 'Keputusan Produk Rusak', 'icon' => 'shield-alert', 'route' => 'qc.rusak-permanen.index', 'active' => 'qc.rusak-permanen.*'],
                        ['label' => 'Master Bahan Baku', 'icon' => 'boxes', 'route' => 'master.bahan.index', 'active' => 'master.bahan.*'],
                        ['label' => 'Laporan Produksi', 'icon' => 'bar-chart-3', 'route' => 'laporan.produksi', 'active' => 'laporan.produksi'],
                    ],
                ],
            ],

            RoleCode::OPERATOR_PRODUKSI => [
                [
                    'section' => 'Operator Produksi',
                    'items' => [
                        ['label' => 'Ringkasan Tugas', 'icon' => 'layout-dashboard', 'route' => 'dashboard.operator', 'active' => 'dashboard.operator'],
                        ['label' => 'Pekerjaan Saya & Rework', 'icon' => 'play-circle', 'route' => 'produksi.operator.tasks', 'active' => 'produksi.operator.*'],
                    ],
                ],
            ],

            RoleCode::STAF_QC => [
                [
                    'section' => 'Quality Control',
                    'items' => [
                        ['label' => 'Ringkasan QC', 'icon' => 'layout-dashboard', 'route' => 'dashboard.qc', 'active' => 'dashboard.qc'],
                        ['label' => 'Antrean Pemeriksaan', 'icon' => 'clipboard-check', 'route' => 'qc.index', 'active' => 'qc.index|qc.show'],
                        ['label' => 'Pengajuan Rusak Permanen', 'icon' => 'x-octagon', 'route' => 'qc.rusak-permanen.index', 'active' => 'qc.rusak-permanen.*'],
                    ],
                ],
            ],

            RoleCode::KEPALA_GUDANG => [
                [
                    'section' => 'Kepala Gudang',
                    'items' => [
                        ['label' => 'Ringkasan Gudang', 'icon' => 'layout-dashboard', 'route' => 'dashboard.gudang', 'active' => 'dashboard.gudang'],
                        ['label' => 'Master Bahan Baku', 'icon' => 'boxes', 'route' => 'master.bahan.index', 'active' => 'master.bahan.*'],
                        ['label' => 'Master Supplier', 'icon' => 'truck', 'route' => 'master.supplier.index', 'active' => 'master.supplier.*'],
                        ['label' => 'Persediaan & Kartu Stok', 'icon' => 'database', 'route' => 'gudang.persediaan.index', 'active' => 'gudang.persediaan.*'],
                        ['label' => 'Rekomendasi Pengadaan', 'icon' => 'sparkles', 'route' => 'gudang.rekomendasi.index', 'active' => 'gudang.rekomendasi.*'],
                        ['label' => 'Purchase Requisition (PR)', 'icon' => 'file-plus', 'route' => 'gudang.pr.index', 'active' => 'gudang.pr.*'],
                        ['label' => 'Purchase Order (PO)', 'icon' => 'file-text', 'route' => 'gudang.po.index', 'active' => 'gudang.po.*'],
                        ['label' => 'Stock Opname', 'icon' => 'clipboard-list', 'route' => 'gudang.opname.index', 'active' => 'gudang.opname.*'],
                        ['label' => 'Konfirmasi Pembatalan', 'icon' => 'shield-question', 'route' => 'gudang.pembatalan.index', 'active' => 'gudang.pembatalan.*'],
                        ['label' => 'Laporan Gudang', 'icon' => 'bar-chart-3', 'route' => 'laporan.gudang', 'active' => 'laporan.gudang'],
                    ],
                ],
            ],

            RoleCode::PETUGAS_GUDANG => [
                [
                    'section' => 'Petugas Gudang',
                    'items' => [
                        ['label' => 'Antrean Operasional', 'icon' => 'layout-dashboard', 'route' => 'dashboard.petugas-gudang', 'active' => 'dashboard.petugas-gudang'],
                        ['label' => 'Persediaan & Kartu Stok', 'icon' => 'database', 'route' => 'gudang.persediaan.index', 'active' => 'gudang.persediaan.*'],
                        ['label' => 'Penyerahan Bahan Produksi', 'icon' => 'package-minus', 'route' => 'gudang.penyerahan-bahan.index', 'active' => 'gudang.penyerahan-bahan.*'],
                        ['label' => 'Pengembalian Bahan', 'icon' => 'package-plus', 'route' => 'gudang.pengembalian-bahan.index', 'active' => 'gudang.pengembalian-bahan.*'],
                        ['label' => 'Penerimaan Hasil Produksi', 'icon' => 'package-check', 'route' => 'gudang.penerimaan-hasil.index', 'active' => 'gudang.penerimaan-hasil.*'],
                        ['label' => 'Picking, Packing & Dispatch', 'icon' => 'scan-barcode', 'route' => 'gudang.penyiapan.index', 'active' => 'gudang.penyiapan.*'],
                        ['label' => 'Penerimaan Supplier & Inbound QC', 'icon' => 'clipboard-check', 'route' => 'gudang.penerimaan-supplier.index', 'active' => 'gudang.penerimaan-supplier.*'],
                        ['label' => 'Retur & Klaim Supplier', 'icon' => 'undo-2', 'route' => 'gudang.klaim.index', 'active' => 'gudang.klaim.*'],
                    ],
                ],
            ],
        };
    }
}
