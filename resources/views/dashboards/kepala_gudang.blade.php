<x-layouts.app
    title="Ringkasan Gudang"
    pageTitle="Area Kerja Kepala Gudang"
    pageDescription="Pantau stok minimum bahan baku, rekomendasi pengadaan, pengajuan PR & PO, stock opname, dan pembatalan."
    :breadcrumbs="[['label' => 'Ringkasan Gudang']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('gudang.pr.index')" variant="primary" icon="file-plus">
            Buat Purchase Requisition
        </x-ui.button>
    </x-slot:primaryAction>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <x-ui.stat-card label="Bahan di Bawah Minimum" value="{{ number_format($stats['bahan_menipis']) }}" hint="Perlu tinjauan pengadaan" icon="alert-triangle" :tone="$stats['bahan_menipis'] > 0 ? 'danger' : 'success'" />
        <x-ui.stat-card label="PR Draf" value="{{ number_format($stats['pr_draf']) }}" hint="Belum diajukan ke Asisten" icon="file-edit" />
        <x-ui.stat-card label="PO Terbuka" value="{{ number_format($stats['po_terbuka']) }}" hint="Menunggu penerimaan supplier" icon="file-text" tone="info" />
        <x-ui.stat-card label="Konfirmasi Pembatalan" value="{{ number_format($stats['pembatalan_menunggu']) }}" hint="Penjualan siap keluar" icon="shield-question" :tone="$stats['pembatalan_menunggu'] > 0 ? 'warning' : 'default'" />
        <x-ui.stat-card label="Stock Opname Draf" value="{{ number_format($stats['opname_draf']) }}" hint="Menunggu pengajuan" icon="clipboard-list" />
    </div>

    <x-ui.card title="Peringatan Bahan Baku di Bawah Minimum" subtitle="Periksa kebutuhan produksi terbuka sebelum menerbitkan PR." :padding="false">
        @if($bahanMenipis->isEmpty())
            <x-ui.empty-state
                icon="boxes"
                title="Tidak ada bahan baku di bawah batas minimum"
                description="Setelah master bahan baku dan saldo persediaan dicatat, bahan yang menipis akan tampil di sini."
            />
        @else
            <x-ui.table :headers="['Kode Bahan', 'Nama Bahan', 'Stok Tersedia', 'Batas Minimum', 'Status']">
                @foreach($bahanMenipis as $bahan)
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#253047]">{{ $bahan->kode_bahan }}</td>
                        <td class="px-4 py-3">{{ $bahan->nama }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $bahan->stok_tersedia, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $bahan->stok_minimum, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <x-ui.badge variant="red">Stok Menipis</x-ui.badge>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layouts.app>
