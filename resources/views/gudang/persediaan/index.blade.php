<x-layouts.app
    title="Persediaan Gudang"
    pageTitle="Persediaan & Saldo Stok"
    pageDescription="Pantau stok fisik, stok layak, stok teralokasi, stok tersedia, dan stok karantina per lokasi."
    :breadcrumbs="[['label' => 'Persediaan']]"
>
    <x-ui.card :padding="false">
        <div class="p-4 border-b border-[#E5E7EB]">
            <form method="GET" action="{{ route('gudang.persediaan.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <x-ui.input label="Cari Item" name="q" :value="$search" placeholder="Kode item, nama bahan, atau produk..." />
                </div>
                <div class="w-48">
                    <x-ui.select label="Jenis Item" name="jenis" placeholder="Semua Jenis" :selected="$jenis" :options="['bahan_baku' => 'Bahan Baku', 'ready_stock' => 'Ready Stock', 'custom' => 'Custom (Terikat Pesanan)']" />
                </div>
                <x-ui.button type="submit" variant="secondary" icon="search">Filter</x-ui.button>
            </form>
        </div>

        <x-ui.table :headers="['Kode Item', 'Nama Item', 'Jenis', 'Lokasi', 'Fisik', 'Layak', 'Teralokasi', 'Tersedia', 'Karantina', 'Kartu Stok']">
            @forelse($persediaan as $p)
                @php
                    $item = $p->itemPersediaan;
                    $namaItem = $item?->bahanBaku?->nama
                            ?? ($item?->jenis_item !== 'custom' ? $item?->produk?->nama : null)
                        ?? ($item?->detailPenjualan ? $item->detailPenjualan->nama_item_snapshot.' ('.$item->detailPenjualan->penjualan?->nomor_penjualan.')' : '-');
                    $satuan = $item?->satuan?->kode ?? '';
                @endphp
                <tr>
                    <td class="px-4 py-3 font-medium text-[#253047]">{{ $item?->kode_item }}</td>
                    <td class="px-4 py-3 font-medium">{{ $namaItem }}</td>
                    <td class="px-4 py-3 text-xs uppercase">{{ str_replace('_', ' ', $item?->jenis_item ?? '') }}</td>
                    <td class="px-4 py-3 text-xs">{{ $p->lokasiPenyimpanan?->nama }}</td>
                    <td class="px-4 py-3">{{ number_format((float) $p->stok_fisik, 2, ',', '.') }} {{ $satuan }}</td>
                    <td class="px-4 py-3">{{ number_format((float) $p->stok_layak, 2, ',', '.') }}</td>
                    <td class="px-4 py-3 text-[#D97706]">{{ number_format((float) $p->stok_teralokasi, 2, ',', '.') }}</td>
                    <td class="px-4 py-3 font-bold text-[#16A34A]">{{ number_format($p->stok_tersedia, 2, ',', '.') }}</td>
                    <td class="px-4 py-3 text-[#DC2626]">{{ number_format((float) $p->stok_karantina, 2, ',', '.') }}</td>
                    <td class="px-4 py-3">
                        <x-ui.button :href="route('gudang.persediaan.kartu-stok', $item)" size="sm" variant="secondary">Kartu Stok</x-ui.button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10"><x-ui.empty-state icon="database" title="Belum ada data persediaan" /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$persediaan" />
    </x-ui.card>
</x-layouts.app>
