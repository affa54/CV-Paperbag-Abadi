<x-layouts.app
    title="Master Bahan Baku"
    pageTitle="Master Bahan Baku"
    pageDescription="Kelola spesifikasi, satuan, batas stok minimum, dan lead time bahan baku produksi. Perubahan saldo stok dilakukan melalui penerimaan/opname."
    :breadcrumbs="[['label' => 'Master Bahan Baku']]"
>
    @can('create', \App\Models\BahanBaku::class)
        <x-slot:primaryAction>
            <x-ui.button variant="primary" icon="plus" x-data="" x-on:click="$dispatch('open-modal', 'modal-tambah-bahan')">
                Tambah Bahan Baku
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <x-ui.card :padding="false">
        <div class="p-4 border-b border-[#E5E7EB]">
            <form method="GET" action="{{ route('master.bahan.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <x-ui.input label="Cari Bahan" name="q" :value="$search" placeholder="Kode atau nama bahan..." />
                </div>
                <div class="w-48">
                    <x-ui.select label="Kategori" name="kategori" placeholder="Semua Kategori" :selected="$kategori" :options="['kertas' => 'Kertas', 'tali' => 'Tali', 'lem' => 'Lem', 'tinta' => 'Tinta', 'aksesoris' => 'Aksesoris', 'packaging' => 'Packaging']" />
                </div>
                <x-ui.button type="submit" variant="secondary" icon="search">Filter</x-ui.button>
            </form>
        </div>

        <x-ui.table :headers="['Bahan', 'Kategori', 'Lokasi Default', 'Stok Tersedia', 'Minimum', 'Lead Time', 'Status', 'Tindakan']">
            @forelse($bahanList as $bahan)
                @php $menipis = (float) $bahan->stok_tersedia_live < (float) $bahan->stok_minimum; @endphp
                <tr>
                    <td class="px-4 py-3 font-medium text-[#253047]">{{ $bahan->nama }}<p class="text-xs text-slate-600">{{ $bahan->supplier->firstWhere('pivot.is_utama', true)?->nama ?? 'Pemasok utama belum dipilih' }}</p><details class="mt-1 text-xs font-normal text-slate-500"><summary class="w-fit cursor-pointer">Kode bahan</summary><span class="mt-1 block font-mono">{{ $bahan->kode_bahan }}</span></details></td>
                    <td class="px-4 py-3 capitalize">{{ $bahan->kategori }}</td>
                    <td class="px-4 py-3 text-xs text-[#6B7280]">{{ $bahan->lokasiDefault?->nama ?? '-' }}</td>
                    <td class="px-4 py-3 font-semibold {{ $menipis ? 'text-[#DC2626]' : 'text-[#253047]' }}">
                        {{ number_format((float) $bahan->stok_tersedia_live, 2, ',', '.') }} {{ $bahan->satuan?->kode }}
                    </td>
                    <td class="px-4 py-3">{{ number_format((float) $bahan->stok_minimum, 2, ',', '.') }} {{ $bahan->satuan?->kode }}</td>
                    <td class="px-4 py-3">{{ $bahan->lead_time_hari }} hari</td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$bahan->is_active ? 'green' : 'red'">{{ $bahan->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                    </td>
                    <td class="px-4 py-3">
                        @can('update', $bahan)
                            <x-ui.button size="sm" variant="secondary" x-data="" x-on:click="$dispatch('open-modal', 'modal-edit-bahan-{{ $bahan->id }}')">Ubah</x-ui.button>
                        @else
                            <span class="text-xs text-[#6B7280]">Hanya baca</span>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-ui.empty-state icon="boxes" title="Belum ada data bahan baku" description="Tambahkan master bahan baku terlebih dahulu." />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-ui.pagination :paginator="$bahanList" />
    </x-ui.card>

    @can('create', \App\Models\BahanBaku::class)
        <x-ui.modal name="modal-tambah-bahan" title="Tambah Master Bahan Baku" maxWidth="lg">
            <form method="POST" action="{{ route('master.bahan.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Kode Bahan" name="kode_bahan" placeholder="BB-KRF-150" required />
                    <x-ui.input label="Nama Bahan" name="nama" required />
                    <x-ui.select label="Kategori" name="kategori" :options="['kertas' => 'Kertas', 'tali' => 'Tali', 'lem' => 'Lem', 'tinta' => 'Tinta', 'aksesoris' => 'Aksesoris', 'packaging' => 'Packaging']" required />
                    <x-ui.select label="Satuan" name="satuan_id" :options="$satuanList->pluck('nama', 'id')->toArray()" required />
                    <x-ui.select label="Lokasi Penyimpanan Default" name="lokasi_default_id" :options="$lokasiList->pluck('nama', 'id')->toArray()" required />
                        <x-ui.select label="Pemasok utama" name="supplier_id" :options="$suppliers->all()" required />
                    <x-ui.input label="Stok Minimum" name="stok_minimum" type="number" step="0.01" value="50" required />
                    <x-ui.input label="Lead Time Pengadaan" name="lead_time_hari" type="number" value="3" suffix="hari" required />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-tambah-bahan')">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Bahan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endcan

    @foreach($bahanList as $bahan)
        @can('update', $bahan)
            <x-ui.modal name="modal-edit-bahan-{{ $bahan->id }}" title="Ubah {{ $bahan->nama }}" maxWidth="lg">
                <form method="POST" action="{{ route('master.bahan.update', $bahan) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input label="Kode Bahan" name="kode_bahan" :value="$bahan->kode_bahan" required />
                        <x-ui.input label="Nama Bahan" name="nama" :value="$bahan->nama" required />
                        <x-ui.select label="Kategori" name="kategori" :selected="$bahan->kategori" :options="['kertas' => 'Kertas', 'tali' => 'Tali', 'lem' => 'Lem', 'tinta' => 'Tinta', 'aksesoris' => 'Aksesoris', 'packaging' => 'Packaging']" required />
                        <x-ui.select label="Satuan" name="satuan_id" :selected="$bahan->satuan_id" :options="$satuanList->pluck('nama', 'id')->toArray()" required />
                        <x-ui.select label="Lokasi Default" name="lokasi_default_id" :selected="$bahan->lokasi_default_id" :options="$lokasiList->pluck('nama', 'id')->toArray()" required />
                        <x-ui.select label="Pemasok utama" name="supplier_id" :options="$suppliers->all()" :selected="$bahan->supplier->firstWhere('pivot.is_utama', true)?->id" required />
                        <x-ui.input label="Stok Minimum" name="stok_minimum" type="number" step="0.01" :value="$bahan->stok_minimum" required />
                        <x-ui.input label="Lead Time" name="lead_time_hari" type="number" :value="$bahan->lead_time_hari" suffix="hari" required />
                        <x-ui.select label="Status" name="is_active" :selected="$bahan->is_active ? '1' : '0'" :options="['1' => 'Aktif', '0' => 'Nonaktif']" required />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-edit-bahan-{{ $bahan->id }}')">Batal</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endcan
    @endforeach
</x-layouts.app>
