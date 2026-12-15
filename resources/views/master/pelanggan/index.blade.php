<x-layouts.app
    title="Pelanggan"
    pageTitle="Data Pelanggan"
    pageDescription="Cari pelanggan berdasarkan nama atau nomor telepon serta kelola alamat pengiriman pelanggan."
    :breadcrumbs="[['label' => 'Pelanggan']]"
>
    @can('create', \App\Models\Pelanggan::class)
        <x-slot:primaryAction>
            <x-ui.button variant="primary" icon="user-plus" x-data="" x-on:click="$dispatch('open-modal', 'modal-tambah-pelanggan')">
                Tambah Pelanggan
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <x-ui.card :padding="false">
        <div class="p-4 border-b border-[#E5E7EB]">
            <form method="GET" action="{{ route('master.pelanggan.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <x-ui.input label="Cari Nama / No. Telepon / WhatsApp" name="q" :value="$search" placeholder="Ketik nama atau nomor telepon..." />
                </div>
                <div class="w-44">
                    <x-ui.select label="Status" name="status" placeholder="Semua" :selected="$status" :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']" />
                </div>
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="secondary" icon="search">Cari</x-ui.button>
                    @if($search !== '' || $status !== '')
                        <x-ui.button :href="route('master.pelanggan.index')" variant="ghost">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        <x-ui.table :headers="['Pelanggan', 'Tipe', 'Telepon / WA', 'Alamat Utama', 'Transaksi', 'Status', 'Tindakan']">
            @forelse($pelanggan as $item)
                @php $defaultAlamat = $item->alamat->firstWhere('is_default', true) ?? $item->alamat->first(); @endphp
                <tr>
                    <td class="px-4 py-3 font-medium text-[#253047]">
                        {{ $item->nama }}
                        <details class="mt-1 text-xs font-normal text-slate-500"><summary class="w-fit cursor-pointer">Kode pelanggan</summary><span class="mt-1 block font-mono">{{ $item->kode_pelanggan }}</span></details>
                    </td>
                    <td class="px-4 py-3 capitalize">{{ $item->tipe_pelanggan }}</td>
                    <td class="px-4 py-3">
                        <p>{{ $item->no_telepon }}</p>
                        @if($item->whatsapp && $item->whatsapp !== $item->no_telepon)
                            <p class="text-xs text-[#6B7280]">WA: {{ $item->whatsapp }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-[#6B7280] max-w-xs truncate">
                        {{ $defaultAlamat ? ($defaultAlamat->label_alamat . ' — ' . $defaultAlamat->alamat_lengkap) : '-' }}
                    </td>
                    <td class="px-4 py-3">{{ $item->penjualan_count }}</td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$item->is_active ? 'green' : 'red'">
                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-ui.badge>
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.button :href="route('master.pelanggan.show', $item)" size="sm" variant="secondary">
                            Lihat Detail
                        </x-ui.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-ui.empty-state icon="users" title="Belum ada data pelanggan" description="Tambahkan pelanggan baru atau ubah kata kunci pencarian." />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-ui.pagination :paginator="$pelanggan" />
    </x-ui.card>

    @can('create', \App\Models\Pelanggan::class)
        <x-ui.modal name="modal-tambah-pelanggan" title="Tambah Pelanggan Baru" maxWidth="lg">
            <form method="POST" action="{{ route('master.pelanggan.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Nama Pelanggan / Perusahaan" name="nama" required />
                    <x-ui.select label="Tipe Pelanggan" name="tipe_pelanggan" :options="['individu' => 'Individu', 'perusahaan' => 'Perusahaan']" selected="individu" required />
                    <x-ui.input label="Nomor Telepon" name="no_telepon" required />
                    <x-ui.input label="Nomor WhatsApp" name="whatsapp" hint="Kosongkan jika sama dengan nomor telepon." />
                    <x-ui.input label="Email (Opsional)" name="email" type="email" />
                    <x-ui.input label="Label Alamat Utama" name="label_alamat" value="Alamat Utama" required />
                </div>
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-[#253047]">Alamat Lengkap <span class="text-[#DC2626]">*</span></label>
                    <textarea name="alamat_lengkap" rows="2" required class="w-full rounded-lg border border-[#E5E7EB] px-3.5 py-2.5 text-sm focus:border-[#333E5B] focus:outline-none"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Kota" name="kota" />
                    <x-ui.input label="Kode Pos" name="kode_pos" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-tambah-pelanggan')">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Pelanggan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endcan
</x-layouts.app>
