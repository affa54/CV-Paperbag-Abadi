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
    <x-ui.card subtitle="Periode berdasarkan tanggal SPK dibuat. Semua hasil QC atas SPK terpilih ikut dihitung." title="Periode laporan">
        <form class="flex flex-wrap items-end gap-3" method="GET">
            <x-ui.input label="Dari tanggal" name="dari" type="date" :value="$dari" />
            <x-ui.input label="Sampai tanggal" name="sampai" type="date" :value="$sampai" />
            <x-ui.select label="Jenis SPK" name="jenis_spk" placeholder="Semua jenis" :selected="request('jenis_spk')" :options="['custom'=>'Custom','restock'=>'Restock']" />
            <x-ui.select label="Status" name="status" placeholder="Semua status" :selected="request('status')" :options="collect(\App\Enums\StatusSpk::cases())->mapWithKeys(fn ($state) => [$state->value => $state->label()])->all()" />
            <x-ui.input label="Tenggat paling lambat" name="tenggat" type="date" :value="request('tenggat')" />
            <x-ui.button type="submit">Terapkan</x-ui.button>
            <x-ui.button :href="url()->current()" variant="secondary">Reset</x-ui.button>
        </form>
    </x-ui.card>
    <x-ui.card title="Hasil produksi dan pemeriksaan">
        <p class="text-sm">{{ $ringkasan['spk_custom'] }} SPK untuk pesanan Custom dan {{ $ringkasan['spk_restock'] }} untuk menambah stok.</p>
            <p class="text-sm"><strong>{{ number_format($ringkasan['hasil_akhir_baik'], 0, ',', '.') }} tas baik</strong> setelah Pra-Packing · {{ $ringkasan['sesi_pemeriksaan'] }} sesi QC termasuk pemeriksaan ulang.</p>
        @if($ringkasan['qc_diperiksa'])
            <p class="mt-2"><strong>{{ number_format($ringkasan['qc_gagal'], 0, ',', '.') }} dari {{ number_format($ringkasan['qc_diperiksa'], 0, ',', '.') }} pemeriksaan unit</strong> dinyatakan gagal.</p>
        @else
            <p class="mt-2 text-sm">Belum ada pemeriksaan untuk SPK ini.</p>
        @endif
        <p class="mt-1 text-sm text-slate-600">{{ $ringkasan['total_rework'] }} dokumen perbaikan · {{ $ringkasan['total_rusak_permanen'] }} pcs rusak permanen</p>
        @if($qcTahap->isNotEmpty())
            <details class="mt-3 text-sm">
                <summary class="cursor-pointer font-semibold">Hasil per tahap, termasuk pemeriksaan ulang</summary>
                @foreach($qcTahap as $tahap)
                    <p class="mt-2">{{ $tahap->nama }} · {{ $tahap->lolos }} lolos · {{ $tahap->gagal }} gagal</p>
                @endforeach
            </details>
        @endif
    </x-ui.card>

    <x-ui.card :padding="false">
        <x-ui.table :headers="['Produk dan SPK', 'Hasil baik', 'Diterima gudang', 'Tenggat', 'Status']">
            @forelse($spkRows as $s)
                <tr>
                    <td class="px-4 py-3"><a class="detail-link" href="{{ route('produksi.spk.show', $s) }}">{{ $s->nama_produk_snapshot }}</a>
                        <p class="text-xs mt-1">{{ $s->nomor_spk }} · {{ ucfirst($s->jenis_spk) }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <strong>{{ $s->jumlah_selesai_baik }}</strong> dari {{ $s->jumlah_target }} pcs
                        <p class="text-xs mt-1">{{ $s->jumlah_rusak_permanen }} rusak permanen</p>
                    </td>
                    <td class="px-4 py-3 font-semibold">{{ number_format($s->serahTerimaProduksi->sum(fn($st) => $st->detailSerahTerima->sum('qty_diterima'))) }}</td>
                    <td class="px-4 py-3">{{ $s->tanggal_target_selesai?->format('d/m/Y') }}</td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$s->status->badgeVariant()">{{ $s->status->label() }}</x-ui.badge></td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state icon="factory" title="Belum ada data SPK" /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
    <x-ui.card title="Unit gagal per kategori utama">
        @forelse($cacatRingkasan as $row)
            <p class="text-sm">{{ $row->kategoriCacat->nama }} · {{ $row->total_cacat }} pcs</p>
        @empty
            <p class="text-sm">Tidak ada rincian cacat untuk periode ini.</p>
        @endforelse
    </x-ui.card>
</x-layouts.app>
