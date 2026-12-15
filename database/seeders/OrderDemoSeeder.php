<?php

namespace Database\Seeders;

use App\Models\HargaProduk;
use App\Models\LokasiPenyimpanan;
use App\Models\Pelanggan;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\User;
use App\Services\SalesService;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderDemoSeeder extends Seeder
{
    public function run(StockService $stock, SalesService $sales): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function () use ($stock, $sales): void {
            $admin = User::where('email', 'penjualan@paperbagabadi.test')->firstOrFail();
            $director = User::where('email', 'pimpinan@paperbagabadi.test')->firstOrFail();
            $warehouse = User::where('email', 'kepala.gudang@paperbagabadi.test')->firstOrFail();
            $location = LokasiPenyimpanan::where('kode_lokasi', 'RAK-BJ-01')->firstOrFail();
            $unit = Satuan::where('kode', 'PCS')->firstOrFail();

            $products = [];
            foreach ([
                ['PB-GLD-S', 'Paperbag Amber Mini', 'Kuning madu', 18, 8, 20, 3200, 740],
                ['PB-BLU-L', 'Paperbag Biru Laut', 'Biru navy', 32, 12, 36, 5200, 350],
                ['PB-SGE-M', 'Paperbag Hijau Sage', 'Hijau sage', 26, 10, 24, 4200, 560],
                ['PB-ROS-S', 'Paperbag Rose Mini', 'Merah muda', 16, 7, 18, 2900, 825],
                ['PB-TRC-L', 'Paperbag Terakota Lebar', 'Terakota', 36, 14, 25, 5100, 410],
                ['PB-INK-M', 'Paperbag Hitam Doff', 'Hitam', 24, 9, 30, 4800, 275],
                ['CT-BTK', 'Tas Butik', 'Biru navy', 28, 10, 35, null, 0],
                ['CT-KUE', 'Tas Kotak Kue', 'Kuning madu', 32, 24, 22, null, 0],
                ['CT-HMP', 'Tas Hampers', 'Hijau sage', 34, 16, 28, null, 0],
            ] as [$code, $name, $color, $length, $width, $height, $price, $quantity]) {
                $product = Produk::firstOrCreate(['kode_produk' => $code], [
                    'nama' => $name, 'warna_default' => $color, 'satuan_id' => $unit->id,
                    'jenis_produk' => $price ? 'ready_stock' : 'custom_template',
                    'ukuran_teks' => "$length x $width x $height cm",
                    'panjang_cm' => $length, 'lebar_cm' => $width, 'tinggi_cm' => $height,
                    'bahan_utama' => 'Art Carton', 'gramatur' => '230 gsm',
                    'jenis_tali_default' => 'Tali kur', 'finishing_default' => 'Doff',
                    'stok_minimum' => $price ? 75 : 0, 'created_by' => $admin->id, 'is_active' => true,
                ]);
                if (! $product->wasRecentlyCreated) {
                    continue;
                }
                $products[$code] = $product;
                if ($price) {
                    HargaProduk::create([
                        'produk_id' => $product->id, 'min_qty' => 1, 'harga_satuan' => $price,
                        'berlaku_mulai' => today(), 'is_active' => true, 'ditetapkan_oleh' => $director->id,
                    ]);
                    $stock->receiveGoodStock($stock->ensureItemForProduk($product), $location->id, $quantity,
                        Produk::class, $product->id, 'DEMO-'.$code, $warehouse, 'Saldo awal contoh katalog');
                }
            }

            foreach ([
                ['Studio Arunika', 'Jl. Kenanga 12, Yogyakarta', 'PB-GLD-S', 120],
                ['Kedai Nara', 'Jl. Cempaka 8, Sleman', 'PB-SGE-M', 75],
                ['Batik Puspa', 'Jl. Taman Sari 36, Surakarta', 'CT-BTK', 250],
                ['Dapur Kemuning', 'Jl. Melati 17, Bantul', 'CT-KUE', 500],
                ['Ruang Rona', 'Jl. Flamboyan 25, Semarang', 'PB-TRC-L', 180],
                ['Kado Seruni', 'Jl. Merpati 9, Magelang', 'CT-HMP', 350],
            ] as $index => [$name, $address, $code, $quantity]) {
                if (! isset($products[$code])) {
                    continue;
                }

                $customer = Pelanggan::firstOrCreate(['kode_pelanggan' => 'DEMO-'.$code], [
                    'nama' => $name, 'tipe_pelanggan' => 'perusahaan',
                    'no_telepon' => '08000000100'.$index, 'is_active' => true, 'created_by' => $admin->id,
                ]);
                if (! $customer->wasRecentlyCreated) {
                    continue;
                }

                $product = $products[$code];
                $destination = $customer->alamat()->create([
                    'nama_penerima' => $name, 'no_telepon' => $customer->no_telepon,
                    'label_alamat' => 'Toko', 'alamat_lengkap' => $address, 'is_default' => true,
                ]);
                $order = ['pelanggan_id' => $customer->id, 'sumber_pelayanan' => 'whatsapp',
                    'alamat_pelanggan_id' => $destination->id, 'metode_penyerahan' => 'dikirim'];
                if ($product->jenis_produk === 'ready_stock') {
                    $sales->createReadyStock($order + [
                        'items' => [['produk_id' => $product->id, 'jumlah_pcs' => $quantity]],
                    ], false, $admin);
                } else {
                    $sales->createCustomOrder($order + [
                        'produk_id' => $product->id, 'jenis_produk' => $name.' · '.$product->nama,
                        'panjang_cm' => $product->panjang_cm, 'lebar_cm' => $product->lebar_cm,
                        'tinggi_cm' => $product->tinggi_cm, 'jumlah_pcs' => $quantity,
                        'warna' => $product->warna_default, 'spesifikasi_bahan' => 'Art Carton 230 gsm',
                        'target_selesai' => today()->addDays(14 + $index),
                    ], null, $admin);
                }
            }
        });
    }
}
