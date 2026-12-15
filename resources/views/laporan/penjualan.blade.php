<x-layouts.app
    title="Laporan Penjualan"
    pageTitle="Laporan Penjualan"
    pageDescription="Analisis transaksi penjualan Ready Stock & Custom beserta status pemenuhan dan pembayaran."
    :breadcrumbs="[['label' => 'Laporan Penjualan']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('laporan.penjualan', request()->query() + ['export' => 'pdf'])" variant="secondary" icon="file-down">Export PDF</x-ui.button>
        <x-ui.button :href="route('laporan.penjualan', request()->query() + ['export' => 'excel'])" variant="primary" icon="sheet">Export Excel</x-ui.button>
    </x-slot:primaryAction>

    <x-ui.card :padding="false">
        <div class="p-4 border-b border-[#E5E7EB]">
            <form method="GET" action="{{ route('laporan.penjualan') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                <x-ui.input label="Dari Tanggal" name="dari" type="date" :value="$dari" />
                <x-ui.input label="Sampai Tanggal" name="sampai" type="date" :value="$sampai" />
                <x-ui.select label="Jenis" name="jenis" placeholder="Semua" :selected="$jenis" :options="['ready_stock' => 'Ready Stock', 'custom' => 'Custom']" />
                <x-ui.select label="Pelanggan" name="pelanggan_id" placeholder="Semua" :selected="$pelangganId" :options="$pelangganList->pluck('nama', 'id')->toArray()" />
                <x-ui.button type="submit" variant="secondary" icon="search">Terapkan Filter</x-ui.button>
            </form>
        </div>

        <div class="px-5 py-4">
            <h2 class="font-bold text-lg">Penjualan sah Rp {{ number_format($total, 2, ',', '.') }}</h2>
            <p class="text-sm mt-1">Pembayaran terverifikasi Rp {{ number_format($verified, 2, ',', '.') }}</p>
            <p class="text-xs text-slate-600 mt-2">Draf, pesanan yang belum disahkan dan pembatalan tidak masuk total.</p>
        </div>
        <x-ui.table :headers="['No. Penjualan', 'Tanggal', 'Pelanggan', 'Jenis', 'Total Transaksi', 'Tervalidasi', 'Status']">
            @forelse($rows as $r)
                <tr>
                    <td class="px-4 py-3 font-semibold"><a href="{{ route('penjualan.show',$r) }}" class="underline">{{ $r->nomor_penjualan }}</a></td>
                    <td class="px-4 py-3">{{ $r->tanggal_transaksi?->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">{{ $r->pelanggan?->nama }}</td>
                    <td class="px-4 py-3">{{ $r->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock' }}</td>
                    <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $r->total_harga, 2, ',', '.') }}</td>
                    <td class="px-4 py-3">Rp {{ number_format($r->verifiedTotal(), 2, ',', '.') }}</td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$r->status->badgeVariant()">{{ $r->status->label() }}</x-ui.badge></td>
                </tr>
            @empty
                <tr><td colspan="7"><x-ui.empty-state icon="bar-chart-3" title="Belum ada data penjualan pada filter ini" /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</x-layouts.app>
