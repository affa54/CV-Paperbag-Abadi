<x-layouts.app title="Pesanan Ready Stock" :pageTitle="$draft ? 'Ubah draf '.$draft->nomor_penjualan : 'Pesanan Ready Stock'"
    :breadcrumbs="[['label' => 'Penjualan', 'url' => route('penjualan.index')], ['label' => 'Ready Stock']]">
    @php
        $products = $produkList->mapWithKeys(fn ($product) => [$product->id => [
            'size' => $product->ukuran_teks,
            'code' => $product->kode_produk,
            'prices' => $product->hargaAktif->map->only(['min_qty', 'max_qty', 'harga_satuan']),
            'image' => \App\Support\ProductImage::source($product),
            'stock' => $product->stok_tersedia_live,
            'material' => trim($product->bahan_utama.' '.$product->gramatur),
        ]]);
        $selected = $produkList->firstWhere('id', request()->integer('produk'));
        $items = old('items', $draft?->detailPenjualan->map->only(['produk_id','jumlah_pcs'])->values()->all() ?? [['produk_id' => $selected?->id ?? '', 'jumlah_pcs' => max(100, $selected?->hargaAktif->min('min_qty') ?? 1)]]);
    @endphp
    <form method="POST" action="{{ $draft ? route('penjualan.ready-stock.update', $draft) : route('penjualan.ready-stock.store') }}"
        x-data="readyOrder(@js($products), @js($items), @js(old('biaya_tambahan', $draft?->biaya_tambahan ?? 0)), @js(old('diskon', $draft?->diskon ?? 0)))"
        class="space-y-5">
        @csrf
        @if($draft)
            @method('PUT')
            <input type="hidden" name="versi_draf" value="{{ old('versi_draf', $draft->readyDraftVersion()) }}">
            <p class="text-sm text-slate-600">Periksa harga terbaru sebelum menyimpan perubahan.</p>
        @else
            <input type="hidden" name="form_id" value="{{ Str::uuid() }}">
        @endif
        <x-ui.card :padding="false">
            <x-ui.alamat :pelanggan="$pelangganList" :draft="$draft">
                <x-ui.input label="Tanggal transaksi" name="tanggal_transaksi" type="date" :value="$draft?->tanggal_transaksi?->toDateString() ?? today()->toDateString()" required />
            </x-ui.alamat>
        </x-ui.card>

        <div class="grid xl:grid-cols-[minmax(0,1fr)_22rem] items-start gap-5">
            <x-ui.card title="Produk pesanan">
                <x-slot:actions>
                    <x-ui.button size="sm" icon="plus" variant="secondary" x-on:click="items.push({produk_id:'', jumlah_pcs:1})"
                        x-bind:disabled="items.length >= {{ $produkList->count() }}">Tambah produk</x-ui.button>
                </x-slot:actions>

                <div class="divide-y divide-line">
                    <template x-for="(row, index) in items" :key="index">
                        <div class="py-4 first-of-type:pt-0">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="text-sm font-medium" x-text="'Produk ' + (index + 1)"></span>
                                <button type="button" x-show="items.length > 1" x-on:click="items.splice(index, 1)"
                                    class="text-red-700 text-xs font-semibold" :aria-label="'Hapus produk ' + (index + 1)">Hapus</button>
                            </div>
                            <div class="grid sm:grid-cols-[auto_1fr] gap-2 sm:gap-4 items-center">
                                <template x-if="products[row.produk_id]">
                                    <div class="flex items-center gap-3 max-sm:order-last">
                                        <img :src="products[row.produk_id].image" class="size-16 sm:size-20 object-contain bg-[#f3f1eb] rounded-lg" alt="">
                                        <div class="text-xs text-slate-600 space-y-1 sm:hidden">
                                            <strong class="text-ink block" x-text="products[row.produk_id]?.code"></strong>
                                            <p x-text="products[row.produk_id]?.size + ' · ' + products[row.produk_id]?.material"></p>
                                            <p x-text="products[row.produk_id]?.stock.toLocaleString('id-ID') + ' pcs tersedia'"></p>
                                        </div>
                                    </div>
                                </template>
                                <label class="min-w-0 space-y-1.5" :class="products[row.produk_id] ? '' : 'sm:col-span-2'">
                                    <span class="sr-only" x-text="'Produk ' + (index + 1)"></span>
                                    <select :name="'items[' + index + '][produk_id]'" x-model="row.produk_id" required
                                        class="block w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm">
                                        <option value="">Pilih produk siap jual</option>
                                        @foreach($produkList as $product)
                                            <option value="{{ $product->id }}"
                                                :disabled="items.some((other, i) => i !== index && other.produk_id == {{ $product->id }})">
                                                {{ $product->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="hidden sm:block text-xs text-slate-600" x-show="products[row.produk_id]"
                                        x-text="[products[row.produk_id]?.code, products[row.produk_id]?.size, products[row.produk_id]?.material, products[row.produk_id]?.stock.toLocaleString('id-ID') + ' pcs tersedia'].join(' · ')"></span>
                                </label>
                            </div>
                            <div class="mt-4 grid grid-cols-[minmax(5rem,6rem)_minmax(0,1fr)_minmax(0,1.25fr)] gap-3 rounded-lg bg-canvas px-3 py-3 text-sm items-center">
                                <label class="text-xs text-slate-600">Jumlah (pcs)
                                    <input type="number" required min="1" step="1" :name="'items[' + index + '][jumlah_pcs]'"
                                        x-model.number="row.jumlah_pcs" class="block w-full rounded-lg border border-line p-2.5 text-sm mt-1.5 text-ink">
                                </label>
                                <div class="text-right text-xs text-slate-600">Per pcs
                                    <div class="mt-2 font-medium text-ink text-sm" x-text="price(row) ? rupiah(price(row)) : '—'"></div>
                                </div>
                                <div class="text-right text-xs text-slate-600">Subtotal
                                    <div class="mt-2 font-bold text-ink text-sm" x-text="price(row) ? rupiah(price(row) * row.jumlah_pcs) : '—'"></div>
                                </div>
                            </div>
                            <p x-cloak x-show="row.produk_id && !price(row)" class="mt-3 text-red-700 text-sm">Belum ada harga untuk jumlah ini. Ubah jumlah atau pilih produk lain.</p>
                            <p x-cloak x-show="row.jumlah_pcs > products[row.produk_id]?.stock" class="mt-3 text-sm text-amber-800">Stok kurang. Kurangi jumlah atau simpan sebagai draf.</p>
                        </div>
                    </template>
                </div>
                <div class="grid sm:grid-cols-2 gap-4 pt-4 border-t border-line">
                    <x-ui.input label="Tanggal yang diminta pelanggan" name="jadwal_pengiriman" type="date" :value="($draft?->tanggal_diminta ?? $draft?->jadwal_pengiriman)?->toDateString()" />
                    <x-ui.input label="Catatan pesanan" name="catatan" :value="$draft?->catatan" placeholder="Opsional" />
                </div>
            </x-ui.card>
            <x-ui.card title="Ringkasan pesanan" class="xl:sticky xl:top-20">
                <div class="space-y-5">
                    <div class="flex items-center justify-between gap-3 text-sm"><span class="text-slate-600">Subtotal produk</span><strong class="tabular-nums" x-text="rupiah(subtotal)"></strong></div>
                    <x-ui.input label="Biaya tambahan (Rp)" name="biaya_tambahan" type="number" min="0" step="0.01" x-model.number="extra" />
                    <x-ui.input label="Diskon (Rp)" name="diskon" type="number" min="0" step="0.01" x-model.number="discount" />
                    <div class="border-t border-line pt-4" aria-live="polite">
                        <p class="text-sm text-slate-600">Total pesanan</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums" x-text="missingPrice ? '—' : rupiah(total)"></p>
                    </div>
                    <p class="text-xs leading-relaxed text-slate-600">Stok baru dialokasikan setelah pesanan disahkan.</p>
                    <div class="grid gap-2">
                        <x-ui.button type="submit" name="aksi" value="draf" variant="secondary" x-bind:disabled="missingPrice">Simpan draf</x-ui.button>
                        @if(in_array(config('payments.ready_stock'), [0, '0'], true))
                        <x-ui.button type="submit" name="aksi" value="sahkan" x-bind:disabled="unavailable || missingPrice"
                            x-on:click="if ($el.form.checkValidity() && !confirm('Sahkan pesanan senilai ' + rupiah(total) + ' dan alokasikan stok?')) $event.preventDefault()">
                            Sahkan pesanan
                        </x-ui.button>
                        @else
                            <p class="text-xs text-slate-600">{{ is_numeric(config('payments.ready_stock')) ? 'Simpan draf lalu catat pembayaran minimal '.config('payments.ready_stock').'% untuk disahkan.' : 'Syarat pembayaran belum ditetapkan. Pesanan dapat disimpan sebagai draf.' }}</p>
                        @endif
                        <x-ui.button :href="$draft ? route('penjualan.show',$draft) : route('penjualan.index')" variant="ghost">Batal</x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        </div>
    </form>
</x-layouts.app>
