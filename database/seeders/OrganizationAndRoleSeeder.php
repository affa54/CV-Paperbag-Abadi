<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Divisi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OrganizationAndRoleSeeder extends Seeder
{
    public function run(): void
    {
        $divisiList = [
            [
                'kode' => 'MANAJEMEN',
                'nama' => 'Manajemen',
                'deskripsi' => 'Pimpinan dan Asisten Pimpinan CV Paperbag Abadi.',
            ],
            [
                'kode' => 'PENJUALAN',
                'nama' => 'Divisi Penjualan',
                'deskripsi' => 'Pelayanan pelanggan, transaksi Ready Stock dan Custom, serta pemantauan pengiriman.',
            ],
            [
                'kode' => 'PRODUKSI',
                'nama' => 'Divisi Produksi & QC',
                'deskripsi' => 'Perencanaan SPK, pengerjaan paperbag, serta pengendalian mutu bertahap.',
            ],
            [
                'kode' => 'GUDANG',
                'nama' => 'Divisi Gudang & Pengadaan',
                'deskripsi' => 'Pengelolaan persediaan bahan baku, barang jadi, pengadaan, dan pengiriman.',
            ],
        ];

        $divisiMap = [];
        foreach ($divisiList as $data) {
            $divisi = Divisi::query()->updateOrCreate(
                ['kode' => $data['kode']],
                [
                    'nama' => $data['nama'],
                    'deskripsi' => $data['deskripsi'],
                    'is_active' => true,
                ]
            );
            $divisiMap[$data['kode']] = $divisi;
        }

        $roles = [
            RoleCode::PIMPINAN,
            RoleCode::ASISTEN_PIMPINAN,
            RoleCode::ADMIN_PENJUALAN,
            RoleCode::KEPALA_PRODUKSI,
            RoleCode::OPERATOR_PRODUKSI,
            RoleCode::STAF_QC,
            RoleCode::KEPALA_GUDANG,
            RoleCode::PETUGAS_GUDANG,
        ];

        $roleMap = [];
        foreach ($roles as $index => $roleCode) {
            $role = Role::query()->updateOrCreate(
                ['kode' => $roleCode->value],
                [
                    'nama' => $roleCode->label(),
                    'dashboard_route' => $roleCode->dashboardRoute(),
                    'deskripsi' => $roleCode->deskripsi(),
                    'urutan' => $index + 1,
                    'is_active' => true,
                ]
            );
            $roleMap[$roleCode->value] = $role;
        }

        $demoUsers = [
            [
                'kode_pegawai' => 'PEG-001',
                'name' => 'Hendra Wijaya',
                'email' => 'pimpinan@paperbagabadi.test',
                'phone' => '08112345001',
                'role' => RoleCode::PIMPINAN,
            ],
            [
                'kode_pegawai' => 'PEG-002',
                'name' => 'Siti Rahmawati',
                'email' => 'asisten@paperbagabadi.test',
                'phone' => '08112345002',
                'role' => RoleCode::ASISTEN_PIMPINAN,
            ],
            [
                'kode_pegawai' => 'PEG-003',
                'name' => 'Dewi Lestari',
                'email' => 'penjualan@paperbagabadi.test',
                'phone' => '08112345003',
                'role' => RoleCode::ADMIN_PENJUALAN,
            ],
            [
                'kode_pegawai' => 'PEG-004',
                'name' => 'Bambang Kusumo',
                'email' => 'kepala.produksi@paperbagabadi.test',
                'phone' => '08112345004',
                'role' => RoleCode::KEPALA_PRODUKSI,
            ],
            [
                'kode_pegawai' => 'PEG-005',
                'name' => 'Agus Santoso',
                'email' => 'operator@paperbagabadi.test',
                'phone' => '08112345005',
                'role' => RoleCode::OPERATOR_PRODUKSI,
            ],
            [
                'kode_pegawai' => 'PEG-006',
                'name' => 'Rina Kartika',
                'email' => 'qc@paperbagabadi.test',
                'phone' => '08112345006',
                'role' => RoleCode::STAF_QC,
            ],
            [
                'kode_pegawai' => 'PEG-007',
                'name' => 'Fajar Pratama',
                'email' => 'kepala.gudang@paperbagabadi.test',
                'phone' => '08112345007',
                'role' => RoleCode::KEPALA_GUDANG,
            ],
            [
                'kode_pegawai' => 'PEG-008',
                'name' => 'Yudi Kurniawan',
                'email' => 'petugas.gudang@paperbagabadi.test',
                'phone' => '08112345008',
                'role' => RoleCode::PETUGAS_GUDANG,
            ],
        ];

        $defaultPassword = Hash::make('password123');

        foreach ($demoUsers as $item) {
            /** @var RoleCode $roleCode */
            $roleCode = $item['role'];

            User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'divisi_id' => $divisiMap[$roleCode->divisiKode()]->id,
                    'role_id' => $roleMap[$roleCode->value]->id,
                    'kode_pegawai' => $item['kode_pegawai'],
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'email_verified_at' => now(),
                    'password' => $defaultPassword,
                    'is_active' => true,
                ]
            );
        }
    }
}
