<x-layouts.app title="Katalog Produk" pageTitle="Katalog paperbag"
    :breadcrumbs="[['label' => 'Katalog Produk']]">
    <x-slot:primaryAction>
        <x-ui.button variant="secondary" icon="file-down" type="submit" form="form-katalog-pdf" class="max-sm:px-3 max-sm:text-xs"><span class="hidden sm:inline">Unduh katalog PDF</span><span class="sm:hidden">Unduh PDF</span></x-ui.button>
        @can('create', \App\Models\Produk::class)
            <x-ui.button variant="primary" icon="plus" class="max-sm:px-3 max-sm:text-xs" x-data="" x-on:click="$dispatch('open-modal', 'modal-tambah-produk')">
                Tambah produk
            </x-ui.button>
        @endcan
    </x-slot:primaryAction>

    <form method="GET" action="{{ route('master.produk.index') }}" class="flex items-center flex-wrap gap-3">
        <label class="flex-1 min-w-48 relative">
            <span class="sr-only">Cari produk</span>
            <i data-lucide="search" class="size-4 absolute top-3.5 left-3.5 text-muted"></i>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, kode, ukuran, bahan atau warna"
                class="bg-white border border-line text-sm rounded-lg w-full pl-10 pr-3 h-11">
        </label>
        <select name="jenis" class="bg-white rounded-lg border border-line h-11 text-sm px-3" aria-label="Jenis produk">
            <option value="">Semua jenis</option>
            <option value="ready_stock" @selected($jenis === 'ready_stock')>Ready Stock</option>
            <option value="custom_template" @selected($jenis === 'custom_template')>Custom</option>
        </select>
        <label class="flex gap-2 text-sm items-center"><input type="checkbox" name="tersedia" value="1" @checked(request()->boolean('tersedia'))> Stok tersedia</label>
        <x-ui.button type="submit" variant="secondary">Cari</x-ui.button>
        @if($search !== '' || $jenis !== '' || request()->boolean('tersedia'))
            <a class="text-sm underline" href="{{ route('master.produk.index') }}">Reset</a>
        @endif
    </form>

    <form id="form-katalog-pdf" data-download method="POST" action="{{ route('master.produk.katalog-pdf') }}"
        x-data="{ selected: [] }" class="space-y-4">
        @csrf
        <input type="hidden" name="q" value="{{ $search }}">
        <input type="hidden" name="jenis" value="{{ $jenis }}">
        <input type="hidden" name="tersedia" value="{{ (int) request()->boolean('tersedia') }}">
        <div class="flex items-center justify-between flex-wrap gap-2 text-sm">
            <strong>{{ $produk->total() }} produk</strong>
            @if($produk->isNotEmpty())
                <button type="submit" class="text-sm font-semibold underline" name="preview" value="1" formtarget="_blank">Pratinjau PDF</button>
                <span class="text-slate-600 text-xs" x-show="!selected.length">PDF memuat semua produk aktif dalam hasil pencarian atau hanya yang dicentang.</span>
                <button x-cloak type="button" class="font-semibold underline underline-offset-4" x-show="selected.length"
                    x-on:click="selected = []" x-text="selected.length + ' dipilih untuk PDF · Hapus pilihan'"></button>
            @endif
        </div>
        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
            @forelse($produk as $item)
                @php
                    $price = $item->hargaAktif->sortBy('min_qty')->first();
                    $ready = $item->jenis_produk === 'ready_stock';
                    $image = \App\Support\ProductImage::source($item);
                @endphp
                <article class="bg-white border border-line rounded-xl overflow-hidden flex flex-col has-checked:ring-2 has-checked:ring-brand">
                    <div class="relative bg-[#f3f1eb]">
                        <img src="{{ $image }}" alt="{{ $item->nama }}" loading="lazy" class="w-full h-44 object-contain">
                        @if($item->is_active)
                            <label class="absolute left-3 top-3 inline-flex items-center gap-1.5 text-xs text-brand bg-white/95 rounded-md cursor-pointer px-2 py-1.5">
                                <input x-model="selected" type="checkbox" name="produk_ids[]" value="{{ $item->id }}" class="size-4"
                                    aria-label="Masukkan {{ $item->nama }} ke PDF"> PDF
                            </label>
                        @endif
                        @if(str_starts_with($image, 'data:image/svg'))
                            <span class="absolute right-3 bottom-2 text-[11px] text-slate-600">Ilustrasi</span>
                        @endif
                    </div>
                    <div class="px-4 pt-4 pb-3 flex flex-col grow">
                        <div class="flex justify-between items-start text-xs text-slate-600 gap-2">
                            <span>{{ $item->kode_produk }}</span>
                            <span class="font-semibold {{ $item->is_active ? 'text-emerald-800' : 'text-red-800' }}">
                                {{ ! $item->is_active ? 'Nonaktif' : ($ready ? number_format($item->stok_tersedia_live, 0, ',', '.').' pcs tersedia' : 'Custom') }}
                            </span>
                        </div>
                        <h2 class="text-base font-bold mt-2">{{ $item->nama }}</h2>
                        <p class="mt-1 mb-4 text-sm text-slate-600">{{ str_replace(' x ', ' × ', $item->ukuran_teks) }} · {{ $item->bahan_utama }} {{ $item->gramatur }}</p>
                        <div class="mt-auto flex gap-2 flex-wrap justify-between items-center border-t border-line pt-3">
                            <div class="text-sm">
                                @if($ready && $price)
                                    <strong class="text-base">Rp {{ number_format($price->harga_satuan, 0, ',', '.') }}</strong> / {{ strtolower($item->satuan->kode) }}
                                    @if($price->min_qty > 1 || $price->max_qty)
                                        <p class="text-xs text-slate-600">{{ $price->min_qty }}{{ $price->max_qty ? '–'.$price->max_qty : '+' }} pcs</p>
                                    @endif
                                @else
                                    {{ $ready ? 'Belum ada harga' : 'Sesuai spesifikasi' }}
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                @can('update', $item)
                                    <button type="button" class="p-2 text-brand hover:bg-canvas rounded-lg" title="Ubah produk"
                                        aria-label="Ubah {{ $item->nama }}" x-on:click="$dispatch('open-modal', 'modal-edit-produk-{{ $item->id }}')">
                                        <i data-lucide="file-edit" class="size-4"></i>
                                    </button>
                                @endcan
                                @can('create', \App\Models\Penjualan::class)
                                    @if($item->is_active && (! $ready || $price))
                                        <x-ui.button size="sm" :href="route($ready ? 'penjualan.ready-stock.create' : 'penjualan.custom.create', ['produk' => $item->id])">
                                            {{ $ready ? 'Pesan' : 'Buat custom' }}
                                        </x-ui.button>
                                    @endif
                                @endcan
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <p class="col-span-full rounded-xl border border-line bg-white p-8 text-center">Tidak ada produk yang cocok. Coba nama atau bahan lain.</p>
            @endforelse
        </div>
    </form>
    <x-ui.pagination :paginator="$produk" />

    @can('create', \App\Models\Produk::class)
        <x-ui.modal name="modal-tambah-produk" title="Tambah Produk ke Katalog" maxWidth="lg">
            <form method="POST" action="{{ route('master.produk.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <p class="text-xs text-[#6B7280]">Harga jual resmi produk ditetapkan secara terpisah oleh Pimpinan.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Foto produk (maks. 2 MB)" type="file" name="foto" accept=".png,.jpg,.jpeg,.webp" />
                <x-ui.input label="Kode Produk" name="kode_produk" placeholder="PB-KRF-M" required />
                    <x-ui.input label="Nama Produk" name="nama" required />
                    <x-ui.select label="Jenis Produk" name="jenis_produk" :options="['ready_stock' => 'Ready Stock', 'custom_template' => 'Template Custom']" selected="ready_stock" required />
                    <x-ui.select label="Satuan" name="satuan_id" :options="$satuanList->pluck('nama', 'id')->toArray()" required />
                    <x-ui.input label="Ukuran (P x L x T)" name="ukuran_teks" placeholder="25 x 10 x 30 cm" required />
                    <x-ui.input label="Bahan Utama" name="bahan_utama" placeholder="Kraft Coklat" required />
                    <x-ui.input label="Gramatur" name="gramatur" placeholder="150 gsm" />
                    <x-ui.input label="Stok Minimum Peringatan" name="stok_minimum" type="number" value="100" suffix="pcs" required />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-tambah-produk')">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Produk</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endcan

    @foreach($produk as $item)
        @can('update', $item)
            <x-ui.modal name="modal-edit-produk-{{ $item->id }}" title="Ubah Informasi {{ $item->nama }}" maxWidth="lg">
                <form method="POST" action="{{ route('master.produk.update', $item) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input label="Foto produk (maks. 2 MB)" type="file" name="foto" accept=".png,.jpg,.jpeg,.webp" />
                <x-ui.input label="Kode Produk" name="kode_produk" :value="$item->kode_produk" required />
                        <x-ui.input label="Nama Produk" name="nama" :value="$item->nama" required />
                        <x-ui.select label="Jenis Produk" name="jenis_produk" :selected="$item->jenis_produk" :options="['ready_stock' => 'Ready Stock', 'custom_template' => 'Template Custom']" required />
                        <x-ui.select label="Satuan" name="satuan_id" :selected="$item->satuan_id" :options="$satuanList->pluck('nama', 'id')->toArray()" required />
                        <x-ui.input label="Ukuran" name="ukuran_teks" :value="$item->ukuran_teks" required />
                        <x-ui.input label="Bahan Utama" name="bahan_utama" :value="$item->bahan_utama" required />
                        <x-ui.input label="Gramatur" name="gramatur" :value="$item->gramatur" />
                        <x-ui.input label="Stok Minimum" name="stok_minimum" type="number" :value="$item->stok_minimum" suffix="pcs" required />
                        <x-ui.select label="Status" name="is_active" :selected="$item->is_active ? '1' : '0'" :options="['1' => 'Aktif', '0' => 'Nonaktif']" required />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-edit-produk-{{ $item->id }}')">Batal</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endcan
    @endforeach
</x-layouts.app>
