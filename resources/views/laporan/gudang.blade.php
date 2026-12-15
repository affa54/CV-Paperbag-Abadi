<x-layouts.app
    title="Laporan Gudang & Pengadaan"
    pageTitle="Laporan Persediaan, Mutasi & Pengadaan Gudang"
    pageDescription="Saldo persediaan aktual, riwayat mutasi stok, serta rekapitulasi PR dan PO."
    :breadcrumbs="[['label' => 'Laporan Gudang']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('laporan.gudang', request()->query() + ['export' => 'pdf'])" variant="secondary" icon="file-down">Export PDF</x-ui.button>
        <x-ui.button :href="route('laporan.gudang', request()->query() + ['export' => 'excel'])" variant="primary" icon="sheet">Export Excel</x-ui.button>
    </x-slot:primaryAction>

    <div class="space-y-6">
        <x-ui.card title="Ringkasan Persediaan Saat Ini" :padding="false">
            <x-ui.table :headers="['Kode Item', 'Nama Item', 'Lokasi', 'Fisik', 'Layak', 'Teralokasi', 'Tersedia', 'Karantina']">
                @forelse($persediaan as $p)
                    @php $item = $p->itemPersediaan; $nama = $item?->bahanBaku?->nama ?? $item?->produk?->nama ?? $item?->kode_item; @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $item?->kode_item }}</td>
                        <td class="px-4 py-3">{{ $nama }}</td>
                        <td class="px-4 py-3 text-xs">{{ $p->lokasiPenyimpanan?->nama }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $p->stok_fisik, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $p->stok_layak, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $p->stok_teralokasi, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 font-semibold text-[#16A34A]">{{ number_format($p->stok_tersedia, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-[#DC2626]">{{ number_format((float) $p->stok_karantina, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-ui.empty-state icon="database" title="Belum ada data persediaan" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

        <x-ui.card title="Riwayat Mutasi Barang Terbaru" :padding="false">
            <x-ui.table :headers="['Tanggal', 'Dokumen Sumber', 'Item', 'Jenis Mutasi', 'Kuantitas', 'Pengguna']">
                @forelse($mutasi as $m)
                    <tr>
                        <td class="px-4 py-3 text-xs">{{ $m->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 font-medium">{{ $m->nomor_dokumen_sumber }}</td>
                        <td class="px-4 py-3 text-xs">{{ $m->itemPersediaan?->bahanBaku?->nama ?? $m->itemPersediaan?->produk?->nama ?? $m->itemPersediaan?->kode_item }}</td>
                        <td class="px-4 py-3 text-xs">{{ $m->jenis_mutasi->label() }}</td>
                        <td class="px-4 py-3 font-semibold">{{ number_format((float) $m->kuantitas, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-xs">{{ $m->pengguna?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-ui.empty-state icon="history" title="Belum ada mutasi stok" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>
    </div>
</x-layouts.app>
