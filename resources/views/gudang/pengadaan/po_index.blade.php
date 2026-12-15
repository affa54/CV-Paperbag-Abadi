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
                    <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $po->total_nilai, 0, ',', '.') }}<details class="mt-2 text-xs font-normal"><summary>Rincian dan penerimaan</summary>
                        @foreach($po->detailPo as $line)
                            <p>{{ $line->bahanBaku->nama }} · {{ $line->qty_dipesan }} × Rp {{ number_format($line->harga_satuan,2,',','.') }} = Rp {{ number_format($line->subtotal,2,',','.') }} · Lolos {{ $line->qty_diterima_lolos }} · Sisa {{ $line->qty_dipesan - $line->qty_diterima_lolos }} {{ $line->satuan->kode }}</p>
                        @endforeach
                        @foreach($po->penerimaanSupplier as $receipt)<p>{{ $receipt->nomor_penerimaan }} · {{ $receipt->tanggal_terima?->format('d/m/Y') }} · {{ $receipt->penerima?->name }} · {{ $receipt->status }}</p>@endforeach
                    </details></td>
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
