<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\OrderDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderEntryTest extends TestCase
{
    use RefreshDatabase;

    private function signInForSales(): Pelanggan
    {
        $this->freezeTime();
        $this->seed();
        $this->actingAs(User::where('email', 'penjualan@paperbagabadi.test')->firstOrFail());

        return Pelanggan::firstOrFail();
    }

    private function readyOrder(Pelanggan $customer): array
    {
        return [
            'pelanggan_id' => $customer->id,
            'metode_penyerahan' => 'dikirim',
            'sumber_pelayanan' => 'whatsapp',
            'tanggal_transaksi' => today()->toDateString(),
            'items' => [['produk_id' => Produk::firstOrFail()->id, 'jumlah_pcs' => 20]],
            'aksi' => 'draf',
        ];
    }

    public function test_typed_address_is_kept_separately_and_reused_by_custom_orders(): void
    {
        $customer = $this->signInForSales();
        $original = $customer->alamat()->sole();
        $destination = [
            'alamat_pengiriman' => 'Jl. Puspa No. 17, Solo',
            'nama_penerima' => 'Rini',
            'telepon_penerima' => '081234567890',
        ];
        $this->post(route('penjualan.ready-stock.store'), $this->readyOrder($customer) + $destination + [
            'alamat_pelanggan_id' => $original->id,
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $ready = Penjualan::latest('id')->firstOrFail();
        $this->assertNotSame($original->id, $ready->alamat_pelanggan_id);
        $this->assertSame($original->alamat_lengkap, $original->fresh()->alamat_lengkap);
        $this->assertSame('Rini', $ready->alamatPelanggan->nama_penerima);
        $this->assertSame('081234567890', $ready->alamatPelanggan->no_telepon);
        $this->get(route('penjualan.show', $ready))->assertOk()->assertSee('Jl. Puspa No. 17, Solo');

        $this->post(route('penjualan.custom.store'), $destination + [
            'pelanggan_id' => $customer->id, 'sumber_pelayanan' => 'whatsapp', 'metode_penyerahan' => 'dikirim',
            'jenis_produk' => 'Tas roti', 'panjang_cm' => 20, 'lebar_cm' => 12, 'tinggi_cm' => 25,
            'jumlah_pcs' => 100, 'spesifikasi_bahan' => 'Kraft coklat',
        ])->assertSessionHasNoErrors()->assertSessionHas('status');
        $custom = Penjualan::latest('id')->firstOrFail();
        $this->assertSame('custom', $custom->jenis_penjualan);
        $this->assertSame($ready->alamat_pelanggan_id, $custom->alamat_pelanggan_id);
        $this->assertSame(2, $customer->alamat()->count());
    }

    public function test_missing_or_foreign_destination_is_rejected_and_pickup_does_not_store_an_address(): void
    {
        $customer = $this->signInForSales();
        $url = route('penjualan.ready-stock.store');
        $data = $this->readyOrder($customer);
        $other = Pelanggan::whereKeyNot($customer->id)->firstOrFail()->alamat()->sole();

        $this->post($url, $data)->assertSessionHasErrors(['alamat_pengiriman']);
        $this->post($url, $data + ['alamat_pelanggan_id' => $other->id, 'alamat_pengiriman' => 'Jalan Mawar'])
            ->assertSessionHas('error', 'Alamat bukan milik pelanggan yang dipilih.');
        $this->assertDatabaseCount('penjualan', 3);

        $data['metode_penyerahan'] = 'ambil_sendiri';
        $data['jadwal_pengiriman'] = today()->addDays(3)->toDateString();
        $this->post($url, $data + ['alamat_pelanggan_id' => $other->id, 'alamat_pengiriman' => 'Jalan Mawar'])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertNull(Penjualan::latest('id')->firstOrFail()->alamat_pelanggan_id);
        $this->assertSame($data['jadwal_pengiriman'], Penjualan::latest('id')->firstOrFail()->tanggal_diminta->toDateString());
        $this->assertSame(1, $customer->alamat()->count());
    }

    public function test_failed_allocation_does_not_leave_a_new_customer_address(): void
    {
        $customer = $this->signInForSales();
        $data = $this->readyOrder($customer);
        $data['aksi'] = 'sahkan';
        $data['items'][0]['jumlah_pcs'] = 999999;
        $data['alamat_pengiriman'] = 'Jl. Merpati 28';

        $this->post(route('penjualan.ready-stock.store'), $data)->assertSessionHas('error');
        $this->assertDatabaseMissing('alamat_pelanggan', ['alamat_lengkap' => 'Jl. Merpati 28']);
        $this->assertDatabaseCount('penjualan', 3);
    }

    public function test_catalog_links_filters_pdf_and_repeat_demo_import(): void
    {
        $this->signInForSales();
        $this->seed(OrderDemoSeeder::class);
        $this->seed(OrderDemoSeeder::class);

        $this->assertDatabaseCount('produk', 12);
        $this->assertDatabaseCount('pelanggan', 9);
        $this->assertDatabaseCount('penjualan', 9);
        $product = Produk::where('kode_produk', 'PB-GLD-S')->sole();
        $template = Produk::where('kode_produk', 'CT-BTK')->sole();
        $this->assertSame(740, app(StockService::class)->availableForProduk($product->id));
        $this->get(route('master.produk.index', ['q' => 'madu']))
            ->assertOk()->assertSee('data:image/svg+xml;base64,')->assertSee($product->nama)
            ->assertSee(route('penjualan.ready-stock.create', ['produk' => $product->id]))->assertDontSee('Paperbag Biru Laut');
        $this->get(route('penjualan.custom.create', ['produk' => $template->id]))
            ->assertOk()->assertSee('value="Tas Butik"', false);
        $pdf = $this->post(route('master.produk.katalog-pdf'), ['produk_ids' => [$product->id, $template->id]]);
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->post(route('master.produk.katalog-pdf'), ['q' => 'TidakAdaProduk'])->assertSessionHas('error');
        $this->post(route('master.produk.katalog-pdf'), ['produk_ids' => [99999]])->assertSessionHasErrors('produk_ids.0');
    }

    public function test_ready_draft_is_editable_once_per_version_before_processing(): void
    {
        $customer = $this->signInForSales();
        $values = $this->readyOrder($customer) + ['alamat_pengiriman' => 'Jl. Uji Draf', 'simpan_alamat' => false];
        $this->post(route('penjualan.ready-stock.store'), $values)->assertSessionHas('status');
        $draft = Penjualan::latest('id')->firstOrFail();
        $number = $draft->nomor_penjualan;
        $count = Penjualan::count();
        $stock = app(StockService::class);
        $product = $values['items'][0]['produk_id'];
        $initial = $stock->availableForProduk($product);
        $this->get(route('penjualan.ready-stock.edit', $draft))->assertOk()->assertSee($number)->assertSee('Uji Draf');
        $url = route('penjualan.ready-stock.update', $draft);
        $values['versi_draf'] = $draft->readyDraftVersion();
        $values['items'][0]['jumlah_pcs'] = 30;
        $values['alamat_pengiriman'] = 'Jl. Draf Baru';
        $this->put($url, $values)->assertSessionHas('status');
        $this->put($url, $values)->assertSessionHas('error');
        $this->assertSame($count, Penjualan::count());
        $this->assertSame($number, $draft->refresh()->nomor_penjualan);
        $this->assertSame(30, $draft->detailPenjualan->sole()->jumlah_pcs);
        $this->assertSame('Jl. Draf Baru', $draft->tujuan()->tujuan());
        $this->assertSame($initial, $stock->availableForProduk($product));
        $values['versi_draf'] = $draft->readyDraftVersion();
        $this->post(route('penjualan.sahkan', $draft))->assertSessionHas('status');
        $this->put($url, $values)->assertSessionHas('error');
        $this->assertSame($initial - 30, $stock->availableForProduk($product));
    }

    public function test_customer_search_primary_address_and_deactivation_keep_approved_destination(): void
    {
        $this->signInForSales();
        $data = ['nama' => 'Toko Uji Kertas', 'no_telepon' => '08000000333', 'tipe_pelanggan' => 'perusahaan',
            'alamat_lengkap' => 'Jalan Bunga 90', 'label_alamat' => 'Toko'];
        $this->post(route('master.pelanggan.store'), $data)->assertSessionHas('status');
        $customer = Pelanggan::where('nama', $data['nama'])->sole();
        foreach ([$customer->nama, $customer->kode_pelanggan, $customer->no_telepon] as $q) {
            $list = $this->get(route('master.pelanggan.index', ['q' => $q]))->assertOk()->viewData('pelanggan');
            $this->assertTrue($list->getCollection()->sole()->is($customer));
        }
        $order = $this->readyOrder($customer) + ['alamat_pelanggan_id' => $customer->alamat()->sole()->id];
        $order['aksi'] = 'sahkan';
        $this->post(route('penjualan.ready-stock.store'), $order)->assertSessionHas('status');
        $sale = $customer->penjualan()->sole();
        $data['nama'] = 'Toko Baru';
        $data['alamat_lengkap'] = 'Jalan Baru 78';
        $this->post(route('master.pelanggan.alamat.store', $customer), $data + ['nama_penerima' => $data['nama'], 'is_default' => 1])->assertSessionHas('status');
        $this->put(route('master.pelanggan.update', $customer), $data + ['is_active' => 0])->assertSessionHas('status');
        $this->assertFalse($customer->refresh()->is_active);
        $this->assertSame('Jalan Baru 78', $customer->alamat()->where('is_default', true)->sole()->alamat_lengkap);
        $this->assertSame('Jalan Bunga 90', $sale->refresh()->tujuan()->tujuan());
        $this->assertSame('Toko Uji Kertas', $sale->namaPemesan());
        $this->post(route('penjualan.ready-stock.store'), $order)->assertSessionHasErrors('pelanggan_id');
    }
}
