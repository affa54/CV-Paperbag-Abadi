<x-layouts.app
    title="Master Supplier"
    pageTitle="Data Supplier"
    pageDescription="Kelola pemasok bahan baku produksi beserta kontak dan daftar bahan yang dipasok."
    :breadcrumbs="[['label' => 'Master Supplier']]"
>
    @can('create', \App\Models\Supplier::class)
        <x-slot:primaryAction>
            <x-ui.button variant="primary" icon="plus" x-data="" x-on:click="$dispatch('open-modal', 'modal-tambah-supplier')">
                Tambah Supplier
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <x-ui.card :padding="false">
        <div class="p-4 border-b border-[#E5E7EB]">
            <form method="GET" action="{{ route('master.supplier.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <x-ui.input label="Cari Supplier" name="q" :value="$search" placeholder="Nama, kode, atau kota supplier..." />
                </div>
                <x-ui.button type="submit" variant="secondary" icon="search">Cari</x-ui.button>
            </form>
        </div>

        <x-ui.table :headers="['Kode', 'Nama Supplier', 'Kontak & Telepon', 'Kota', 'Bahan Dipasok', 'Status', 'Tindakan']">
            @forelse($suppliers as $sup)
                <tr>
                    <td class="px-4 py-3 font-medium text-[#253047]">{{ $sup->kode_supplier }}</td>
                    <td class="px-4 py-3 font-medium text-[#253047]">{{ $sup->nama }}</td>
                    <td class="px-4 py-3 text-xs">
                        <p class="font-medium">{{ $sup->kontak_person ?? '-' }}</p>
                        <p class="text-[#6B7280]">{{ $sup->no_telepon }}</p>
                    </td>
                    <td class="px-4 py-3">{{ $sup->kota ?? '-' }}</td>
                    <td class="px-4 py-3 text-xs text-[#6B7280]">
                        {{ $sup->bahanBaku->pluck('nama')->implode(', ') ?: '-' }}
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$sup->is_active ? 'green' : 'red'">{{ $sup->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                    </td>
                    <td class="px-4 py-3">
                        @can('update', $sup)
                            <x-ui.button size="sm" variant="secondary" x-data="" x-on:click="$dispatch('open-modal', 'modal-edit-supplier-{{ $sup->id }}')">Ubah</x-ui.button>
                        @else
                            <span class="text-xs text-[#6B7280]">Hanya baca</span>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-ui.empty-state icon="truck" title="Belum ada data supplier" description="Tambahkan supplier pemasok bahan baku." />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-ui.pagination :paginator="$suppliers" />
    </x-ui.card>

    @can('create', \App\Models\Supplier::class)
        <x-ui.modal name="modal-tambah-supplier" title="Tambah Supplier Baru" maxWidth="lg">
            <form method="POST" action="{{ route('master.supplier.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Kode Supplier" name="kode_supplier" placeholder="SUP-001" required />
                    <x-ui.input label="Nama Supplier" name="nama" required />
                    <x-ui.input label="Kontak Person" name="kontak_person" />
                    <x-ui.input label="No. Telepon" name="no_telepon" required />
                    <x-ui.input label="Kota" name="kota" />
                    <x-ui.input label="Email" name="email" type="email" />
                </div>
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-[#253047]">Alamat Lengkap <span class="text-[#DC2626]">*</span></label>
                    <textarea name="alamat" rows="2" required class="w-full rounded-lg border border-[#E5E7EB] px-3.5 py-2.5 text-sm focus:border-[#333E5B] focus:outline-none"></textarea>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-[#253047]">Bahan yang Disediakan</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto border border-[#E5E7EB] rounded-lg p-3">
                        @foreach($bahanList as $b)
                            <label class="flex items-center gap-2 text-xs text-[#253047]">
                                <input type="checkbox" name="bahan_ids[]" value="{{ $b->id }}" class="rounded border-[#E5E7EB] text-[#333E5B]">
                                <span>{{ $b->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-tambah-supplier')">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Supplier</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endcan

    @foreach($suppliers as $sup)
        @can('update', $sup)
            <x-ui.modal name="modal-edit-supplier-{{ $sup->id }}" title="Ubah {{ $sup->nama }}" maxWidth="lg">
                <form method="POST" action="{{ route('master.supplier.update', $sup) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input label="Kode Supplier" name="kode_supplier" :value="$sup->kode_supplier" required />
                        <x-ui.input label="Nama Supplier" name="nama" :value="$sup->nama" required />
                        <x-ui.input label="Kontak Person" name="kontak_person" :value="$sup->kontak_person" />
                        <x-ui.input label="No. Telepon" name="no_telepon" :value="$sup->no_telepon" required />
                        <x-ui.input label="Kota" name="kota" :value="$sup->kota" />
                        <x-ui.select label="Status" name="is_active" :selected="$sup->is_active ? '1' : '0'" :options="['1' => 'Aktif', '0' => 'Nonaktif']" required />
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-[#253047]">Alamat Lengkap <span class="text-[#DC2626]">*</span></label>
                        <textarea name="alamat" rows="2" required class="w-full rounded-lg border border-[#E5E7EB] px-3.5 py-2.5 text-sm">{{ $sup->alamat }}</textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-edit-supplier-{{ $sup->id }}')">Batal</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endcan
    @endforeach
</x-layouts.app>
