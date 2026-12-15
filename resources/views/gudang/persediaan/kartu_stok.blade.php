<x-layouts.app
    title="Kartu Stok {{ $item->kode_item }}"
    pageTitle="Kartu Stok — {{ $item->kode_item }}"
    pageDescription="Riwayat mutasi masuk, keluar, alokasi, karantina, dan penyesuaian dengan dokumen sumber yang dapat ditelusuri."
    :breadcrumbs="[['label' => 'Persediaan', 'url' => route('gudang.persediaan.index')], ['label' => $item->kode_item]]"
>
    <x-ui.card :padding="false">
        <x-ui.table :headers="['Tanggal', 'Dokumen Sumber', 'Jenis Mutasi', 'Lokasi', 'Kuantitas', 'Saldo Fisik', 'Saldo Layak', 'Karantina', 'Pengguna']">
            @forelse($mutasi as $m)
                <tr>
                    <td class="px-4 py-3 text-xs">{{ $m->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium">{{ $m->nomor_dokumen_sumber }}</td>
                    <td class="px-4 py-3 text-xs">{{ $m->jenis_mutasi->label() }}</td>
                    <td class="px-4 py-3 text-xs">{{ $m->lokasiPenyimpanan?->nama }}</td>
                    <td class="px-4 py-3 font-semibold">{{ number_format((float) $m->kuantitas, 2, ',', '.') }}</td>
                    <td class="px-4 py-3">{{ number_format((float) $m->saldo_fisik_sesudah, 2, ',', '.') }}</td>
                    <td class="px-4 py-3">{{ number_format((float) $m->saldo_layak_sesudah, 2, ',', '.') }}</td>
                    <td class="px-4 py-3">{{ number_format((float) $m->saldo_karantina_sesudah, 2, ',', '.') }}</td>
                    <td class="px-4 py-3 text-xs">{{ $m->pengguna?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="9"><x-ui.empty-state icon="history" title="Belum ada mutasi stok" /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$mutasi" />
    </x-ui.card>
</x-layouts.app>
