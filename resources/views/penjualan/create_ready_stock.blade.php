<x-layouts.app
    title="Buat Penjualan Ready Stock"
    pageTitle="Buat Penjualan Ready Stock"
    pageDescription="Simpan draf tanpa mengubah stok, atau sahkan penjualan untuk mengalokasikan stok dan meneruskan penyiapan ke Gudang."
    :breadcrumbs="[['label' => 'Penjualan', 'url' => route('penjualan.index')], ['label' => 'Buat Ready Stock']]"
>
    @php
        $produkJson = $produkList->map(fn($p) => [
            'id' => $p->id,
            'nama' => $p->kode_produk.' — '.$p->nama.' ('.$p->ukuran_teks.')',
            'harga' => $p->hargaProduk->map->only(['min_qty','max_qty','harga_satuan']),
            'foto' => \App\Support\PrivateFile::disk($p->foto_path) ? route('berkas', ['produk', $p->id]) : null,
            'stok' => (int) $p->stok_tersedia_live,
        ])->values();
    @endphp

    <form
        method="POST"
        action="{{ route('penjualan.ready-stock.store') }}"
        x-data="{
            produkMap: @js($produkJson),
            customer: @js(old('pelanggan_id','')), address: @js(old('alamat_pelanggan_id','')),
            items: @js(old('items', [['produk_id' => '', 'jumlah_pcs' => 100]])),
            biayaTambahan: 0,
            diskon: 0,
            findProduk(id) {
                return this.produkMap.find(p => String(p.id) === String(id)) || { harga: [], stok: 0 };
            },
            price(row) {
                const rule = this.findProduk(row.produk_id).harga.find(r => row.jumlah_pcs >= r.min_qty && (!r.max_qty || row.jumlah_pcs <= r.max_qty));
                return Number(rule?.harga_satuan || 0);
            },
            subtotal() {
                return this.items.reduce((sum, row) => sum + (this.price(row) * (Number(row.jumlah_pcs) || 0)), 0);
            },
            total() {
                return Math.max(0, this.subtotal() + Number(this.biayaTambahan || 0) - Number(this.diskon || 0));
            },
            rupiah(val) {
                return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
            }
        }"
        class="space-y-6"
    >
        @csrf

        <x-ui.card title="1. Informasi Pelanggan & Penyerahan">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <x-ui.select
                    label="Pelanggan"
                    name="pelanggan_id"
                    x-model="customer" x-on:change="address = ''"
                    :options="$pelangganList->mapWithKeys(fn($p) => [$p->id => $p->nama.' ('.$p->no_telepon.')'])->toArray()"
                    required
                />
                <x-ui.alamat :pelanggan="$pelangganList" />
                <x-ui.select label="Sumber Pelayanan" name="sumber_pelayanan" :options="['whatsapp' => 'WhatsApp', 'datang_langsung' => 'Datang Langsung']" selected="whatsapp" required />
                <x-ui.select label="Metode Penyerahan" name="metode_penyerahan" :options="['ambil_sendiri' => 'Ambil Sendiri', 'dikirim' => 'Dikirim']" selected="dikirim" required />
                <x-ui.input label="Tanggal Transaksi" name="tanggal_transaksi" type="date" :value="now()->toDateString()" required />
                <x-ui.input label="Jadwal Pengiriman / Pengambilan" name="jadwal_pengiriman" type="date" />
                <x-ui.input label="Catatan Transaksi" name="catatan" placeholder="Catatan khusus pelanggan..." />
            </div>
        </x-ui.card>

        <x-ui.card title="2. Pilih Produk Katalog Ready Stock">
            <x-slot:actions>
                <x-ui.button type="button" size="sm" variant="secondary" icon="plus" x-on:click="items.push({ produk_id: '', jumlah_pcs: 50 })">
                    Tambah Baris Produk
                </x-ui.button>
            </x-slot:actions>

            <div class="space-y-3">
                <template x-for="(row, idx) in items" :key="idx">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                        <div class="md:col-span-5 space-y-1.5">
                            <label class="block text-xs font-medium text-[#253047]">Produk Katalog <span class="text-[#DC2626]">*</span></label>
                            <select :name="'items['+idx+'][produk_id]'" x-model="row.produk_id" required class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2 text-sm">
                                <option value="">Pilih produk...</option>
                                <template x-for="p in produkMap" :key="p.id">
                                    <option :value="p.id" x-text="p.nama + ' — Stok: ' + p.stok + ' pcs'"></option>
                                </template>
                            </select>
                            <div x-show="row.produk_id" class="flex items-center gap-2 mt-2 text-xs">
                                <template x-if="findProduk(row.produk_id).foto"><img class="w-20 h-16 object-contain" loading="lazy" :alt="findProduk(row.produk_id).nama" :src="findProduk(row.produk_id).foto"></template>
                                <span x-show="!findProduk(row.produk_id).foto">Foto belum tersedia</span>
                                <strong x-show="!price(row)" class="text-red-700">Harga belum tersedia untuk jumlah ini.</strong>
                                <strong x-show="row.jumlah_pcs > findProduk(row.produk_id).stok" class="text-amber-800">Stok kurang, simpan sebagai draf.</strong>
                            </div>
                        </div>

                        <div class="md:col-span-2 space-y-1.5">
                            <label class="block text-xs font-medium text-[#253047]">Jumlah (pcs) <span class="text-[#DC2626]">*</span></label>
                            <input type="number" min="1" :name="'items['+idx+'][jumlah_pcs]'" x-model.number="row.jumlah_pcs" required class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2 text-sm">
                        </div>

                        <div class="md:col-span-2 text-xs">
                            <p class="text-[#6B7280]">Harga Satuan</p>
                            <p class="font-semibold text-[#253047]" x-text="rupiah(price(row))"></p>
                        </div>

                        <div class="md:col-span-2 text-xs">
                            <p class="text-[#6B7280]">Subtotal</p>
                            <p class="font-bold text-[#333E5B]" x-text="rupiah(price(row) * (row.jumlah_pcs || 0))"></p>
                        </div>

                        <div class="md:col-span-1 flex justify-end">
                            <button type="button" x-show="items.length > 1" x-on:click="items.splice(idx, 1)" class="p-2 text-[#DC2626] hover:bg-red-50 rounded-lg" title="Hapus baris">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4 pt-4 border-t border-[#E5E7EB]">
                <x-ui.input label="Biaya Tambahan (Rp)" name="biaya_tambahan" type="number" x-model.number="biayaTambahan" value="0" />
                <x-ui.input label="Diskon (Rp)" name="diskon" type="number" x-model.number="diskon" value="0" />
                <div class="rounded-xl bg-[#333E5B] text-white p-4 flex flex-col justify-center">
                    <p class="text-xs text-white/75">Total Penjualan</p>
                    <p class="text-xl font-bold text-[#F4C542]" x-text="rupiah(total())"></p>
                </div>
            </div>
        </x-ui.card>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <x-ui.button :href="route('penjualan.index')" variant="ghost">Batal</x-ui.button>
            <x-ui.button type="submit" name="aksi" value="draf" variant="secondary" icon="save">
                Simpan Draf
            </x-ui.button>
            <x-ui.button type="submit" x-on:click="if (!confirm('Sahkan dan alokasikan stok untuk ' + rupiah(total()) + '?')) $event.preventDefault()" name="aksi" value="sahkan" variant="primary" icon="check-circle-2">
                Sahkan Penjualan & Alokasikan Stok
            </x-ui.button>
        </div>
    </form>
</x-layouts.app>
