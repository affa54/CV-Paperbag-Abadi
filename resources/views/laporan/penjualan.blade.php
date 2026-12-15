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

    <div class="mb-5 grid gap-4 sm:grid-cols-2">
        <x-ui.card>
            <p class="text-sm text-slate-600">Penjualan sah</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-ink">Rp {{ number_format($total, 2, ',', '.') }}</p>
            <p class="mt-2 text-xs text-slate-500">Draf, pesanan belum disahkan, dan pembatalan tidak dihitung.</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-sm text-slate-600">Pembayaran terverifikasi</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-ink">Rp {{ number_format($verified, 2, ',', '.') }}</p>
            <p class="mt-2 text-xs text-slate-500">Jumlah pembayaran yang sudah diperiksa.</p>
        </x-ui.card>
    </div>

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

        <div class="hidden sm:block">
        <x-ui.table :headers="['Pelanggan', 'Tanggal', 'Jenis', 'Total', 'Dibayar', 'Status']">
            @forelse($rows as $r)
                <tr>
                    <td class="px-4 py-3 font-medium"><a href="{{ route('penjualan.show',$r) }}" class="detail-link">{{ $r->pelanggan?->nama }}</a><details class="mt-1 text-xs text-slate-500"><summary class="w-fit cursor-pointer">Nomor pesanan</summary><span class="mt-1 block">{{ $r->nomor_penjualan }}</span></details></td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $r->tanggal_transaksi?->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $r->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap font-semibold tabular-nums">Rp {{ number_format((float) $r->total_harga, 2, ',', '.') }}</td>
                    <td class="px-4 py-3 whitespace-nowrap tabular-nums">Rp {{ number_format($r->verifiedTotal(), 2, ',', '.') }}</td>
                    <td class="px-4 py-3 whitespace-nowrap"><x-ui.badge :variant="$r->status->badgeVariant()">{{ $r->status->label() }}</x-ui.badge></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="bar-chart-3" title="Belum ada data penjualan pada filter ini" /></td></tr>
            @endforelse
        </x-ui.table>
        </div>

        <div class="divide-y divide-line sm:hidden">
            @forelse($rows as $r)
                <div class="px-4 py-4 hover:bg-canvas">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('penjualan.show', $r) }}" class="truncate font-semibold text-ink hover:underline">{{ $r->pelanggan?->nama }}</a>
                            <p class="mt-1 text-xs text-slate-600">{{ $r->tanggal_transaksi?->format('d/m/Y') }} · {{ $r->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock' }}</p>
                        </div>
                        <x-ui.badge :variant="$r->status->badgeVariant()">{{ $r->status->label() }}</x-ui.badge>
                    </div>
                    <div class="mt-3 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 text-sm">
                        <span class="font-semibold tabular-nums">Rp {{ number_format((float) $r->total_harga, 2, ',', '.') }}</span>
                        <span class="text-xs text-slate-600">Dibayar Rp {{ number_format($r->verifiedTotal(), 2, ',', '.') }}</span>
                    </div>
                    <details class="mt-2 text-xs text-slate-500" x-on:click.stop><summary class="w-fit cursor-pointer">Nomor pesanan</summary><span class="mt-1 block">{{ $r->nomor_penjualan }}</span></details>
                </div>
            @empty
                <div class="px-4"><x-ui.empty-state icon="bar-chart-3" title="Belum ada data penjualan pada filter ini" /></div>
            @endforelse
        </div>
    </x-ui.card>
</x-layouts.app>
