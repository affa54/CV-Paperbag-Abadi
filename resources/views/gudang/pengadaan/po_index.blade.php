<x-layouts.app
    title="Purchase Order (PO)"
    pageTitle="Daftar Purchase Order (PO)"
    pageDescription="Penerbitan PO berdasarkan PR yang disetujui Asisten Pimpinan. Penerbitan PO tidak langsung menambah stok."
    :breadcrumbs="[['label' => 'Purchase Order']]"
>
    <x-ui.card :padding="false">
        <x-ui.table :headers="['No. PO', 'No. PR', 'Supplier', 'Tanggal PO', 'ETA', 'Total Nilai', 'Status', 'Cetak']">
            @forelse($poList as $po)
                <tr>
                    <td class="px-4 py-3 font-semibold">{{ $po->nomor_po }}</td>
                    <td class="px-4 py-3">{{ $po->purchaseRequisition?->nomor_pr }}</td>
                    <td class="px-4 py-3">{{ $po->supplier?->nama }}</td>
                    <td class="px-4 py-3">{{ $po->tanggal_po?->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">{{ $po->eta?->format('d/m/Y') ?? '-' }}</td>
                    <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $po->total_nilai, 0, ',', '.') }}</td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$po->status->badgeVariant()">{{ $po->status->label() }}</x-ui.badge></td>
                    <td class="px-4 py-3">
                        @if(auth()->user()->hasRole(\App\Enums\RoleCode::KEPALA_GUDANG, \App\Enums\RoleCode::ASISTEN_PIMPINAN, \App\Enums\RoleCode::PIMPINAN))
                            <x-ui.button :href="route('gudang.po.pdf', $po)" size="sm" variant="secondary" icon="file-down">Cetak PO</x-ui.button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-ui.empty-state icon="file-text" title="Belum ada Purchase Order" /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$poList" />
    </x-ui.card>
</x-layouts.app>
