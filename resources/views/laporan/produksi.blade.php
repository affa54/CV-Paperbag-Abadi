<x-layouts.app
    title="Laporan Produksi & QC"
    pageTitle="Laporan Produksi & Quality Control"
    pageDescription="Realisasi SPK Custom dan RESTOCK, kegagalan QC, rework, rusak permanen, dan serah terima Gudang."
    :breadcrumbs="[['label' => 'Laporan Produksi']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('laporan.produksi', request()->query() + ['export' => 'pdf'])" variant="secondary" icon="file-down">Export PDF</x-ui.button>
        <x-ui.button :href="route('laporan.produksi', request()->query() + ['export' => 'excel'])" variant="primary" icon="sheet">Export Excel</x-ui.button>
    </x-slot:primaryAction>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat-card label="SPK Custom / RESTOCK" value="{{ $ringkasan['spk_custom'] }} / {{ $ringkasan['spk_restock'] }}" icon="factory" />
        <x-ui.stat-card label="Total Pemeriksaan / Gagal QC" value="{{ number_format($ringkasan['qc_diperiksa']) }} / {{ number_format($ringkasan['qc_gagal']) }}" icon="search-check" />
        <x-ui.stat-card label="Total Dokumen Rework" value="{{ number_format($ringkasan['total_rework']) }}" icon="wrench" tone="warning" />
        <x-ui.stat-card label="Produk Rusak Permanen" value="{{ number_format($ringkasan['total_rusak_permanen']) }} pcs" icon="x-octagon" tone="danger" />
    </div>

    <x-ui.card :padding="false">
        <x-ui.table :headers="['No. SPK', 'Jenis', 'Produk', 'Target', 'Hasil Baik', 'Rusak Permanen', 'Diterima Gudang', 'Tenggat', 'Status']">
            @forelse($spkRows as $s)
                <tr>
                    <td class="px-4 py-3 font-semibold">{{ $s->nomor_spk }}</td>
                    <td class="px-4 py-3 uppercase text-xs font-semibold">{{ $s->jenis_spk }}</td>
                    <td class="px-4 py-3">{{ $s->nama_produk_snapshot }}</td>
                    <td class="px-4 py-3">{{ number_format($s->jumlah_target) }}</td>
                    <td class="px-4 py-3 text-[#16A34A] font-semibold">{{ number_format($s->jumlah_selesai_baik) }}</td>
                    <td class="px-4 py-3 text-[#DC2626]">{{ number_format($s->jumlah_rusak_permanen) }}</td>
                    <td class="px-4 py-3 font-semibold">{{ number_format($s->serahTerimaProduksi->sum(fn($st) => $st->detailSerahTerima->sum('qty_diterima'))) }}</td>
                    <td class="px-4 py-3">{{ $s->tanggal_target_selesai?->format('d/m/Y') }}</td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$s->status->badgeVariant()">{{ $s->status->label() }}</x-ui.badge></td>
                </tr>
            @empty
                <tr><td colspan="9"><x-ui.empty-state icon="factory" title="Belum ada data SPK" /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
</x-layouts.app>
