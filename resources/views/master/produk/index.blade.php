<x-layouts.app
    title="Katalog Produk"
    pageTitle="Katalog Produk Paperbag"
    pageDescription="Daftar produk Ready Stock dan template Custom beserta harga berlaku dan stok tersedia dari Gudang."
    :breadcrumbs="[['label' => 'Katalog Produk']]"
>
    <x-slot:primaryAction>
        <form id="form-katalog-pdf" data-download method="POST" action="{{ route('master.produk.katalog-pdf') }}" class="inline">
            @csrf
            <x-ui.button type="submit" variant="secondary" icon="file-down">
                Cetak Katalog PDF
            </x-ui.button>
        </form>
        @can('create', \App\Models\Produk::class)
            <x-ui.button variant="primary" icon="plus" x-data="" x-on:click="$dispatch('open-modal', 'modal-tambah-produk')">
                Tambah Produk
            </x-ui.button>
        @endcan
    </x-slot:primaryAction>

    <x-ui.card :padding="false">
        <div class="p-4 border-b border-[#E5E7EB]">
            <form method="GET" action="{{ route('master.produk.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <x-ui.input label="Cari Produk" name="q" :value="$search" placeholder="Kode, nama produk, atau bahan..." />
                </div>
                <div class="w-48">
                    <x-ui.select label="Jenis Produk" name="jenis" placeholder="Semua Jenis" :selected="$jenis" :options="['ready_stock' => 'Ready Stock', 'custom_template' => 'Template Custom']" />
                </div>
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="secondary" icon="search">Filter</x-ui.button>
                    @if($search !== '' || $jenis !== '')
                        <x-ui.button :href="route('master.produk.index')" variant="ghost">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        <x-ui.table :headers="['Pilih PDF', 'Kode', 'Nama Produk', 'Ukuran & Bahan', 'Harga Berlaku', 'Stok Tersedia', 'Status', 'Tindakan']">
            @forelse($produk as $item)
                @php $hargaDasar = $item->hargaProduk->first(); @endphp
                <tr>
                    <td class="px-4 py-3">
                        <input type="checkbox" name="produk_ids[]" value="{{ $item->id }}" form="form-katalog-pdf" class="rounded border-[#E5E7EB] text-[#333E5B]">
                    </td>
                    <td class="px-4 py-3 font-medium text-[#253047]"><x-ui.berkas jenis="produk" :id="$item->id" :path="$item->foto_path" :label="$item->nama" compact />{{ $item->kode_produk }}</td>
                    <td class="px-4 py-3">
                        <p class="font-medium text-[#253047]">{{ $item->nama }}</p>
                        <p class="text-xs text-[#6B7280]">{{ $item->jenis_produk === 'ready_stock' ? 'Ready Stock' : 'Template Custom' }}</p>
                    </td>
                    <td class="px-4 py-3 text-xs text-[#6B7280]">
                        <p>{{ $item->ukuran_teks }}</p>
                        <p>{{ $item->bahan_utama }} {{ $item->gramatur }}</p>
                    </td>
                    <td class="px-4 py-3 font-medium text-[#253047]">
                        @if($hargaDasar)
                            Rp {{ number_format((float) $hargaDasar->harga_satuan, 0, ',', '.') }}
                            <span class="block text-[11px] font-normal text-[#6B7280]">Min. {{ $hargaDasar->min_qty }} {{ $item->satuan?->kode }}</span>
                        @else
                            <span class="text-xs text-[#D97706]">Belum ditetapkan</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 font-semibold text-[#253047]">
                        {{ $item->jenis_produk === 'ready_stock' ? number_format((int) $item->stok_tersedia_live).' '.$item->satuan?->kode : 'Sesuai pesanan' }}
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$item->is_active ? 'green' : 'red'">
                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-ui.badge>
                    </td>
                    <td class="px-4 py-3">
                        @can('update', $item)
                            <x-ui.button size="sm" variant="secondary" x-data="" x-on:click="$dispatch('open-modal', 'modal-edit-produk-{{ $item->id }}')">
                                Ubah Info
                            </x-ui.button>
                        @else
                            <span class="text-xs text-[#6B7280]">Hanya baca</span>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-ui.empty-state icon="shopping-bag" title="Katalog produk kosong" description="Tambahkan produk paperbag terlebih dahulu." />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-ui.pagination :paginator="$produk" />
    </x-ui.card>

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
