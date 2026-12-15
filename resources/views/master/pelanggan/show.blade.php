<x-layouts.app
    title="Detail Pelanggan"
    pageTitle="{{ $pelanggan->nama }}"
    pageDescription="Kode Pelanggan: {{ $pelanggan->kode_pelanggan }} • Telepon: {{ $pelanggan->no_telepon }}"
    :breadcrumbs="[['label' => 'Pelanggan', 'url' => route('master.pelanggan.index')], ['label' => $pelanggan->nama]]"
>
    @can('update', $pelanggan)
        <x-slot:primaryAction>
            <x-ui.button variant="secondary" icon="map-pin-plus" x-data="" x-on:click="$dispatch('open-modal', 'modal-tambah-alamat')">
                Tambah Alamat Pengiriman
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-ui.card title="Informasi Pelanggan">
            @can('update', $pelanggan)
                <form method="POST" action="{{ route('master.pelanggan.update', $pelanggan) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-ui.input label="Nama Pelanggan" name="nama" :value="$pelanggan->nama" required />
                    <x-ui.select label="Tipe Pelanggan" name="tipe_pelanggan" :selected="$pelanggan->tipe_pelanggan" :options="['individu' => 'Individu', 'perusahaan' => 'Perusahaan']" required />
                    <x-ui.input label="No. Telepon" name="no_telepon" :value="$pelanggan->no_telepon" required />
                    <x-ui.input label="WhatsApp" name="whatsapp" :value="$pelanggan->whatsapp" />
                    <x-ui.input label="Email" name="email" type="email" :value="$pelanggan->email" />
                    <x-ui.select label="Status" name="is_active" :selected="$pelanggan->is_active ? '1' : '0'" :options="['1' => 'Aktif', '0' => 'Nonaktif']" required />
                    <x-ui.button type="submit" variant="primary" class="w-full">Simpan Perubahan</x-ui.button>
                </form>
            @else
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-xs text-[#6B7280]">Tipe</dt><dd class="font-medium capitalize">{{ $pelanggan->tipe_pelanggan }}</dd></div>
                    <div><dt class="text-xs text-[#6B7280]">Telepon / WA</dt><dd class="font-medium">{{ $pelanggan->no_telepon }} / {{ $pelanggan->whatsapp }}</dd></div>
                    <div><dt class="text-xs text-[#6B7280]">Email</dt><dd class="font-medium">{{ $pelanggan->email ?? '-' }}</dd></div>
                </dl>
            @endcan
        </x-ui.card>

        <div class="lg:col-span-2 space-y-6">
            <x-ui.card title="Daftar Alamat Pengiriman" subtitle="Pelanggan dapat memiliki lebih dari satu alamat pengiriman.">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse($pelanggan->alamat as $alamat)
                        <div class="rounded-xl border border-[#E5E7EB] p-4 bg-[#F6F7FB] space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-[#253047]">{{ $alamat->label_alamat }}</span>
                                @if($alamat->is_default)
                                    <x-ui.badge variant="blue">Utama</x-ui.badge>
                                @endif
                            </div>
                            <p class="text-xs font-medium text-[#333E5B]">{{ $alamat->nama_penerima }} ({{ $alamat->no_telepon }})</p>
                            <p class="text-xs text-[#6B7280] leading-relaxed">{{ $alamat->alamat_lengkap }}</p>
                            @if($alamat->kota)
                                <p class="text-xs text-[#6B7280]">{{ $alamat->kota }} {{ $alamat->kode_pos }}</p>
                            @endif
                        </div>
                    @empty
                        <x-ui.empty-state icon="map-pin" title="Belum ada alamat" description="Tambahkan alamat pengiriman pelanggan." />
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card title="Riwayat Transaksi Pelanggan" :padding="false">
                @if($pelanggan->penjualan->isEmpty())
                    <x-ui.empty-state icon="receipt" title="Belum ada transaksi" description="Pesanan pelanggan ini akan muncul di sini." />
                @else
                    <x-ui.table :headers="['No. Penjualan', 'Jenis', 'Tanggal', 'Total', 'Status']">
                        @foreach($pelanggan->penjualan as $trx)
                            <tr>
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('penjualan.show', $trx) }}" class="text-[#333E5B] hover:underline">{{ $trx->nomor_penjualan }}</a>
                                </td>
                                <td class="px-4 py-3">{{ $trx->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock' }}</td>
                                <td class="px-4 py-3">{{ $trx->tanggal_transaksi?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">Rp {{ number_format((float) $trx->total_harga, 0, ',', '.') }}</td>
                                <td class="px-4 py-3"><x-ui.badge :variant="$trx->status->badgeVariant()">{{ $trx->status->label() }}</x-ui.badge></td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        </div>
    </div>

    @can('update', $pelanggan)
        <x-ui.modal name="modal-tambah-alamat" title="Tambah Alamat Pengiriman" maxWidth="md">
            <form method="POST" action="{{ route('master.pelanggan.alamat.store', $pelanggan) }}" class="space-y-4">
                @csrf
                <x-ui.input label="Label Alamat" name="label_alamat" placeholder="Kantor Cabang / Gudang" required />
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Nama Penerima" name="nama_penerima" :value="$pelanggan->nama" required />
                    <x-ui.input label="No. Telepon Penerima" name="no_telepon" :value="$pelanggan->no_telepon" required />
                </div>
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-[#253047]">Alamat Lengkap <span class="text-[#DC2626]">*</span></label>
                    <textarea name="alamat_lengkap" rows="3" required class="w-full rounded-lg border border-[#E5E7EB] px-3.5 py-2.5 text-sm focus:border-[#333E5B] focus:outline-none"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Kota" name="kota" />
                    <x-ui.input label="Kode Pos" name="kode_pos" />
                </div>
                <label class="flex items-center gap-2 text-sm text-[#253047]">
                    <input type="checkbox" name="is_default" value="1" class="rounded border-[#E5E7EB] text-[#333E5B]">
                    <span>Jadikan alamat pengiriman utama</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-tambah-alamat')">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Alamat</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endcan
</x-layouts.app>
