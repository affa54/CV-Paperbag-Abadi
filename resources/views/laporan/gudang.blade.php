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
    <x-ui.card subtitle="Periode berlaku untuk mutasi, PR dan PO. Persediaan menunjukkan saldo saat ini." title="Periode laporan">
        <form class="flex flex-wrap items-end gap-3" method="GET">
            <x-ui.input label="Dari tanggal" name="dari" type="date" :value="$dari" />
            <x-ui.input label="Sampai tanggal" name="sampai" type="date" :value="$sampai" />
            <x-ui.button type="submit">Terapkan</x-ui.button>
            <x-ui.button :href="url()->current()" variant="secondary">Reset</x-ui.button>
        </form>
    </x-ui.card>
    <div class="space-y-6">
        <x-ui.card title="Ringkasan Persediaan Saat Ini" :padding="false">
            <x-ui.table :headers="['Kode Item', 'Nama Item', 'Lokasi', 'Fisik', 'Layak', 'Teralokasi', 'Tersedia', 'Karantina']">
                @forelse($persediaan as $p)
                    @php $item = $p->itemPersediaan; $nama = $item->namaTampil(); @endphp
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
                        <td class="px-4 py-3 text-xs">{{ $m->itemPersediaan->namaTampil() }}</td>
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
    <x-ui.card title="Pengadaan" subtitle="{{ $prCount }} PR · {{ $poList->count() }} PO · Rp {{ number_format($poList->sum('total_nilai'),2,',','.') }}">
        <x-ui.table :headers="['Nomor PO','Tanggal','Pemasok','Status','Total']">
            @forelse($poList as $po)
                <tr><td class="p-3">{{ $po->nomor_po }}</td><td class="p-3">{{ $po->tanggal_po->format('d/m/Y') }}</td>
                <td class="p-3">{{ $po->supplier->nama }}</td><td class="p-3">{{ $po->status->label() }}</td><td class="p-3">Rp {{ number_format($po->total_nilai,2,',','.') }}</td></tr>
            @empty<tr><td colspan="5" class="p-3">Belum ada PO pada periode ini.</td></tr>@endforelse
        </x-ui.table>
    </x-ui.card>
</x-layouts.app>
