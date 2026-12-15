<?php

namespace Database\Seeders;

use App\Models\KategoriCacat;
use App\Models\LokasiPenyimpanan;
use App\Models\Satuan;
use App\Models\TahapProduksi;
use Illuminate\Database\Seeder;

class MasterReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $satuanList = [
            ['kode' => 'PCS', 'nama' => 'Pieces (Pcs)', 'is_desimal' => false],
            ['kode' => 'LBR', 'nama' => 'Lembar', 'is_desimal' => true],
            ['kode' => 'KG', 'nama' => 'Kilogram (Kg)', 'is_desimal' => true],
            ['kode' => 'ROLL', 'nama' => 'Roll', 'is_desimal' => true],
            ['kode' => 'MTR', 'nama' => 'Meter', 'is_desimal' => true],
            ['kode' => 'PACK', 'nama' => 'Pack', 'is_desimal' => false],
            ['kode' => 'LTR', 'nama' => 'Liter', 'is_desimal' => true],
        ];

        foreach ($satuanList as $item) {
            Satuan::query()->updateOrCreate(['kode' => $item['kode']], $item + ['is_active' => true]);
        }

        $lokasiList = [
            ['kode_lokasi' => 'RAK-BB-01', 'nama' => 'Rak Bahan Baku Kertas', 'zona' => 'bahan_baku'],
            ['kode_lokasi' => 'RAK-BB-02', 'nama' => 'Rak Tali, Lem & Aksesoris', 'zona' => 'bahan_baku'],
            ['kode_lokasi' => 'RAK-BJ-01', 'nama' => 'Rak Barang Jadi Ready Stock', 'zona' => 'barang_jadi'],
            ['kode_lokasi' => 'ZONA-CUSTOM', 'nama' => 'Area Barang Jadi Custom', 'zona' => 'barang_jadi'],
            ['kode_lokasi' => 'ZONA-KARANTINA', 'nama' => 'Zona Karantina QC', 'zona' => 'karantina'],
            ['kode_lokasi' => 'ZONA-PACKING', 'nama' => 'Area Picking & Packing', 'zona' => 'packing'],
        ];

        foreach ($lokasiList as $item) {
            LokasiPenyimpanan::query()->updateOrCreate(['kode_lokasi' => $item['kode_lokasi']], $item + ['is_active' => true]);
        }

        $tahapList = [
            [
                'kode_tahap' => 'PERSIAPAN',
                'nama' => 'Persiapan & Pemotongan Bahan',
                'urutan_default' => 1,
                'titik_qc_kode' => null,
                'standar_qc_default' => 'Ukuran potongan presisi sesuai pola SPK.',
                'wajib_default' => true,
                'membutuhkan_cetak' => false,
            ],
            [
                'kode_tahap' => 'PENCETAKAN',
                'nama' => 'Pencetakan / Sablon / Offset',
                'urutan_default' => 2,
                'titik_qc_kode' => 'qc_hasil_cetak',
                'standar_qc_default' => 'Warna tajam, posisi logo tepat, tidak luntur atau berbayang.',
                'wajib_default' => false,
                'membutuhkan_cetak' => true,
            ],
            [
                'kode_tahap' => 'PELIPATAN',
                'nama' => 'Pelipatan & Pengeleman Bodi',
                'urutan_default' => 3,
                'titik_qc_kode' => 'qc_pelipatan',
                'standar_qc_default' => 'Lipatan simetris, sambungan lem kuat dan tidak bocor.',
                'wajib_default' => true,
                'membutuhkan_cetak' => false,
            ],
            [
                'kode_tahap' => 'PENALIAN',
                'nama' => 'Pelubangan & Pemasangan Tali',
                'urutan_default' => 4,
                'titik_qc_kode' => 'qc_penalian',
                'standar_qc_default' => 'Panjang tali seragam, simpul kuat, mata ayam/lubang rapi.',
                'wajib_default' => true,
                'membutuhkan_cetak' => false,
            ],
            [
                'kode_tahap' => 'PRA_PACKING',
                'nama' => 'Pemeriksaan Akhir & Pra-Packing',
                'urutan_default' => 5,
                'titik_qc_kode' => 'qc_pra_packing',
                'standar_qc_default' => 'Bersih, utuh, jumlah per ikat sesuai standar siap kirim.',
                'wajib_default' => true,
                'membutuhkan_cetak' => false,
            ],
        ];

        foreach ($tahapList as $item) {
            TahapProduksi::query()->updateOrCreate(['kode_tahap' => $item['kode_tahap']], $item + ['is_active' => true]);
        }

        $cacatList = [
            ['kode_cacat' => 'CETAK-BLUR', 'nama' => 'Hasil Cetak Kabur / Berbayang', 'tingkat_keparahan' => 'mayor'],
            ['kode_cacat' => 'CETAK-WARNA', 'nama' => 'Warna Tidak Sesuai Desain Acuan', 'tingkat_keparahan' => 'mayor'],
            ['kode_cacat' => 'LEM-LEPAS', 'nama' => 'Sambungan Lem Terbuka / Kurang Kuat', 'tingkat_keparahan' => 'minor'],
            ['kode_cacat' => 'LIPAT-MIRING', 'nama' => 'Lipatan Tidak Simetris / Miring', 'tingkat_keparahan' => 'minor'],
            ['kode_cacat' => 'TALI-RUSAK', 'nama' => 'Pemasangan Tali Lepas / Tidak Seimbang', 'tingkat_keparahan' => 'minor'],
            ['kode_cacat' => 'SOBEK-FISIK', 'nama' => 'Kertas Sobek / Terlipat Permanen', 'tingkat_keparahan' => 'kritis'],
        ];

        foreach ($cacatList as $item) {
            KategoriCacat::query()->updateOrCreate(['kode_cacat' => $item['kode_cacat']], $item + ['is_active' => true]);
        }
    }
}
