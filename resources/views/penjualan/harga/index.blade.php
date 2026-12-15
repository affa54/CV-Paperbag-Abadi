<x-layouts.app
    title="Penetapan Harga & Tarif Custom"
    pageTitle="Penetapan Harga Produk & Tarif Custom"
    pageDescription="Tetapkan harga Ready Stock, harga dasar Custom, dan tarif opsi cetakan/tali/finishing. Perubahan harga tidak mengubah transaksi lama."
    :breadcrumbs="[['label' => 'Penetapan Harga']]"
>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Harga Ready Stock --}}
        <x-ui.card title="Tetapkan Harga Ready Stock">
            <form method="POST" action="{{ route('penjualan.harga.produk.store') }}" class="space-y-4">
                @csrf
                <x-ui.select label="Produk Ready Stock" name="produk_id" :options="$produkList->where('jenis_produk', 'ready_stock')->pluck('nama', 'id')->toArray()" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Min. Qty" name="min_qty" type="number" value="1" suffix="pcs" required />
                    <x-ui.input label="Max. Qty" name="max_qty" type="number" placeholder="Tak terbatas" suffix="pcs" />
                </div>
                <x-ui.input label="Harga Satuan (Rp)" name="harga_satuan" type="number" step="100" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Berlaku Mulai" name="berlaku_mulai" type="date" :value="now()->toDateString()" required />
                    <x-ui.input label="Berlaku Sampai" name="berlaku_sampai" type="date" />
                </div>
                <x-ui.input label="Catatan" name="catatan" />
                <x-ui.button type="submit" variant="primary" class="w-full">Simpan Harga Ready Stock</x-ui.button>
            </form>
        </x-ui.card>

        {{-- Form Harga Dasar Custom --}}
        <x-ui.card title="Tetapkan Harga Dasar Custom">
            <form method="POST" action="{{ route('penjualan.harga.dasar-custom.store') }}" class="space-y-4">
                @csrf
                <x-ui.input label="Kode Aturan" name="kode_aturan" placeholder="HDC-KRAFT-01" required />
                <x-ui.input label="Nama Aturan" name="nama_aturan" placeholder="Paperbag Custom Standar" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Min. Qty" name="min_qty" type="number" value="100" suffix="pcs" required />
                    <x-ui.input label="Max. Qty" name="max_qty" type="number" suffix="pcs" />
                </div>
                <x-ui.input label="Harga Dasar / Pcs (Rp)" name="harga_dasar_per_pcs" type="number" step="100" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Berlaku Mulai" name="berlaku_mulai" type="date" :value="now()->toDateString()" required />
                    <x-ui.input label="Berlaku Sampai" name="berlaku_sampai" type="date" />
                </div>
                <x-ui.button type="submit" variant="primary" class="w-full">Simpan Harga Dasar Custom</x-ui.button>
            </form>
        </x-ui.card>

        {{-- Form Tarif Opsi Custom --}}
        <x-ui.card title="Tetapkan Tarif Opsi Custom">
            <form method="POST" action="{{ route('penjualan.harga.tarif-custom.store') }}" class="space-y-4">
                @csrf
                <x-ui.select
                    label="Opsi Custom"
                    name="opsi_custom_id"
                    :options="$opsiCustomList->mapWithKeys(fn($o) => [$o->id => strtoupper($o->kategori).' — '.$o->nama_opsi])->toArray()"
                    required
                />
                <x-ui.select label="Tipe Tarif" name="tipe_tarif" :options="['per_pcs' => 'Per Produk (Pcs)', 'biaya_tetap' => 'Biaya Tetap (Setup/Desain)']" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Min. Qty" name="min_qty" type="number" value="1" suffix="pcs" required />
                    <x-ui.input label="Max. Qty" name="max_qty" type="number" suffix="pcs" />
                </div>
                <x-ui.input label="Nominal Tarif (Rp)" name="nominal" type="number" step="100" required />
                <x-ui.input label="Berlaku Mulai" name="berlaku_mulai" type="date" :value="now()->toDateString()" required />
                <x-ui.button type="submit" variant="primary" class="w-full">Simpan Tarif Opsi</x-ui.button>
            </form>
        </x-ui.card>
    </div>

    {{-- Riwayat Harga Produk --}}
    <x-ui.card title="Daftar & Riwayat Harga Ready Stock" :padding="false">
        <x-ui.table :headers="['Produk', 'Rentang Qty', 'Harga Satuan', 'Masa Berlaku', 'Ditetapkan Oleh', 'Status']">
            @forelse($hargaProdukList as $hp)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $hp->produk?->nama }}</td>
                    <td class="px-4 py-3">{{ number_format($hp->min_qty) }} – {{ $hp->max_qty ? number_format($hp->max_qty) : '∞' }} pcs</td>
                    <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $hp->harga_satuan, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-xs text-[#6B7280]">{{ $hp->berlaku_mulai?->format('d/m/Y') }} s/d {{ $hp->berlaku_sampai?->format('d/m/Y') ?? 'Seterusnya' }}</td>
                    <td class="px-4 py-3 text-xs">{{ $hp->ditetapkanOleh?->name }}</td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$hp->is_active ? 'green' : 'gray'">{{ $hp->is_active ? 'Berlaku' : 'Riwayat' }}</x-ui.badge></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="tags" title="Belum ada harga produk" description="Tetapkan harga Ready Stock pada formulir di atas." /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    {{-- Daftar Tarif Custom --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card title="Harga Dasar Custom" :padding="false">
            <x-ui.table :headers="['Kode', 'Nama Aturan', 'Rentang Qty', 'Harga/Pcs', 'Status']">
                @forelse($hargaDasarCustomList as $hc)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $hc->kode_aturan }}</td>
                        <td class="px-4 py-3">{{ $hc->nama_aturan }}</td>
                        <td class="px-4 py-3">{{ number_format($hc->min_qty) }} – {{ $hc->max_qty ? number_format($hc->max_qty) : '∞' }}</td>
                        <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $hc->harga_dasar_per_pcs, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><x-ui.badge :variant="$hc->is_active ? 'green' : 'gray'">{{ $hc->is_active ? 'Berlaku' : 'Riwayat' }}</x-ui.badge></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-ui.empty-state icon="sliders-horizontal" title="Belum ada harga dasar custom" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

        <x-ui.card title="Tarif Opsi Custom (Cetak, Desain, Tali, Finishing)" :padding="false">
            <x-ui.table :headers="['Kategori', 'Opsi', 'Tipe', 'Nominal', 'Status']">
                @forelse($tarifCustomList as $tc)
                    <tr>
                        <td class="px-4 py-3 uppercase text-xs font-semibold">{{ $tc->opsiCustom?->kategori }}</td>
                        <td class="px-4 py-3">{{ $tc->opsiCustom?->nama_opsi }}</td>
                        <td class="px-4 py-3 text-xs">{{ $tc->tipe_tarif === 'per_pcs' ? 'Per Pcs' : 'Biaya Tetap' }}</td>
                        <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $tc->nominal, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><x-ui.badge :variant="$tc->is_active ? 'green' : 'gray'">{{ $tc->is_active ? 'Berlaku' : 'Riwayat' }}</x-ui.badge></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-ui.empty-state icon="sliders-horizontal" title="Belum ada tarif opsi custom" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>
    </div>
</x-layouts.app>
