<x-layouts.app
    title="Laporan Gudang & Pengadaan"
    pageTitle="Laporan gudang"
    pageDescription="Pilih bagian yang ingin dilihat. Unduhan mencakup ketiga bagian."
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
            <x-ui.select label="Jenis barang untuk saldo dan mutasi" name="jenis_item" placeholder="Semua jenis" :selected="request('jenis_item')" :options="['bahan_baku'=>'Bahan baku','ready_stock'=>'Ready Stock','custom'=>'Custom']" />
            <x-ui.button type="submit">Terapkan</x-ui.button>
            <x-ui.button :href="url()->current()" variant="secondary">Reset</x-ui.button>
        </form>
    </x-ui.card>
    <div x-data="{ tab: 'saldo' }" class="space-y-5">
        <div class="section-tabs" role="group" aria-label="Bagian laporan gudang">
            <button type="button" @click="tab = 'saldo'" :aria-pressed="tab === 'saldo'">Persediaan saat ini</button>
            <button type="button" @click="tab = 'mutasi'" :aria-pressed="tab === 'mutasi'">Mutasi barang</button>
            <button type="button" @click="tab = 'pengadaan'" :aria-pressed="tab === 'pengadaan'">Pengadaan</button>
        </div>
        <x-ui.card x-show="tab === 'saldo'" :padding="false">
            <x-ui.stock-list :balances="$persediaan" />
        </x-ui.card>

        <x-ui.card x-show="tab === 'mutasi'" x-cloak title="Riwayat mutasi barang" :padding="false">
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

    <x-ui.card x-show="tab === 'pengadaan'" x-cloak title="Pengadaan" subtitle="{{ $prCount }} PR · {{ $poList->count() }} PO · Rp {{ number_format($poList->sum('total_nilai'),2,',','.') }}">
        <x-ui.table :headers="['Nomor PO','Tanggal','Pemasok','Status','Total']">
            @forelse($poList as $po)
                <tr><td class="p-3">{{ $po->nomor_po }}</td><td class="p-3">{{ $po->tanggal_po->format('d/m/Y') }}</td>
                <td class="p-3">{{ $po->supplier->nama }}</td><td class="p-3">{{ $po->status->label() }}</td><td class="p-3">Rp {{ number_format($po->total_nilai,2,',','.') }}</td></tr>
            @empty<tr><td colspan="5" class="p-3">Belum ada PO pada periode ini.</td></tr>@endforelse
        </x-ui.table>
    </x-ui.card>
    </div>
</x-layouts.app>
