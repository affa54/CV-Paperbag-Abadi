<x-layouts.app
    title="Akun Pegawai"
    pageTitle="Pengelolaan Akun Pegawai"
    pageDescription="Buat dan atur hak akses akun pegawai internal CV Paperbag Abadi."
    :breadcrumbs="[['label' => 'Akun Pegawai']]"
>
    <x-slot:primaryAction>
        <x-ui.button variant="primary" icon="user-plus" x-data="" x-on:click="$dispatch('open-modal', 'modal-tambah-pegawai')">
            Tambah Pegawai
        </x-ui.button>
    </x-slot:primaryAction>

    <x-ui.card :padding="false">
        <div class="p-4 border-b border-[#E5E7EB]">
            <form method="GET" action="{{ route('master.users.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <x-ui.input label="Cari Pegawai" name="q" :value="$search" placeholder="Nama, email, atau kode pegawai..." />
                </div>
                <div class="w-56">
                    <x-ui.select
                        label="Filter Jabatan"
                        name="role_id"
                        placeholder="Semua Jabatan"
                        :selected="$roleId"
                        :options="$roles->pluck('nama', 'id')->toArray()"
                    />
                </div>
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="secondary" icon="search">Cari</x-ui.button>
                    @if($search !== '' || $roleId > 0)
                        <x-ui.button :href="route('master.users.index')" variant="ghost">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </div>

        <x-ui.table :headers="['Kode', 'Nama Pegawai', 'Email', 'Divisi', 'Jabatan', 'Status', 'Tindakan']">
            @forelse($users as $item)
                <tr>
                    <td class="px-4 py-3 font-medium text-[#253047]">{{ $item->kode_pegawai }}</td>
                    <td class="px-4 py-3">
                        <p class="font-medium text-[#253047]">{{ $item->name }}</p>
                        @if($item->phone)
                            <p class="text-xs text-[#6B7280]">{{ $item->phone }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-[#6B7280]">{{ $item->email }}</td>
                    <td class="px-4 py-3">{{ $item->divisi?->nama }}</td>
                    <td class="px-4 py-3 font-medium">{{ $item->role?->nama }}</td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$item->is_active ? 'green' : 'red'">
                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-ui.badge>
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.button
                            size="sm"
                            variant="secondary"
                            x-data=""
                            x-on:click="$dispatch('open-modal', 'modal-edit-pegawai-{{ $item->id }}')"
                        >
                            Ubah
                        </x-ui.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-ui.empty-state icon="users" title="Tidak ada data pegawai" description="Belum ada pegawai yang sesuai dengan filter pencarian." />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-ui.pagination :paginator="$users" />
    </x-ui.card>

    {{-- Modal Tambah Pegawai --}}
    <x-ui.modal name="modal-tambah-pegawai" title="Tambah Akun Pegawai Baru" maxWidth="lg">
        <form method="POST" action="{{ route('master.users.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input label="Kode Pegawai" name="kode_pegawai" placeholder="PEG-009" required />
                <x-ui.input label="Nama Lengkap" name="name" required />
                <x-ui.input label="Email Login" name="email" type="email" required />
                <x-ui.input label="No. Telepon" name="phone" placeholder="08..." />
                <x-ui.select label="Divisi" name="divisi_id" :options="$divisiList->pluck('nama', 'id')->toArray()" required />
                <x-ui.select label="Jabatan / Role" name="role_id" :options="$roles->pluck('nama', 'id')->toArray()" required />
            </div>
            <x-ui.input label="Kata Sandi Awal" name="password" type="password" hint="Minimal 8 karakter." required />
            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-tambah-pegawai')">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Akun</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    @foreach($users as $item)
        <x-ui.modal name="modal-edit-pegawai-{{ $item->id }}" title="Ubah Akun {{ $item->name }}" maxWidth="lg">
            <form method="POST" action="{{ route('master.users.update', $item) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Nama Lengkap" name="name" :value="$item->name" required />
                    <x-ui.input label="Email Login" name="email" type="email" :value="$item->email" required />
                    <x-ui.input label="No. Telepon" name="phone" :value="$item->phone" />
                    <x-ui.select label="Status Akun" name="is_active" :selected="$item->is_active ? '1' : '0'" :options="['1' => 'Aktif', '0' => 'Nonaktif']" required />
                    <x-ui.select label="Divisi" name="divisi_id" :selected="$item->divisi_id" :options="$divisiList->pluck('nama', 'id')->toArray()" required />
                    <x-ui.select label="Jabatan / Role" name="role_id" :selected="$item->role_id" :options="$roles->pluck('nama', 'id')->toArray()" required />
                </div>
                <x-ui.input label="Kata Sandi Baru (Opsional)" name="password" type="password" hint="Kosongkan jika tidak mengubah kata sandi." />
                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-edit-pegawai-{{ $item->id }}')">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
</x-layouts.app>
