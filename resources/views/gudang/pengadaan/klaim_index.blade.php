<x-layouts.app
    title="Retur & Klaim Supplier"
    pageTitle="Retur & Klaim Supplier"
    pageDescription="Klaim atas bahan baku yang gagal Inbound QC dan proses retur barang karantina ke supplier."
    :breadcrumbs="[['label' => 'Retur & Klaim Supplier']]"
>
    <x-ui.card :padding="false">
        <x-ui.table :headers="['No. Klaim', 'No. PO', 'Supplier', 'Bahan Baku', 'Qty Gagal', 'Status', 'Tindakan']">
            @forelse($klaimList as $klm)
                <tr>
                    <td class="px-4 py-3 font-semibold">{{ $klm->nomor_klaim }}</td>
                    <td class="px-4 py-3">{{ $klm->purchaseOrder?->nomor_po }}</td>
                    <td class="px-4 py-3">{{ $klm->supplier?->nama }}</td>
                    <td class="px-4 py-3">{{ $klm->bahanBaku?->nama }}</td>
                    <td class="px-4 py-3 font-semibold text-[#DC2626]">{{ $klm->qty_gagal }} {{ $klm->bahanBaku?->satuan?->kode }}<p class="text-xs font-normal text-ink">{{ $klm->alasan_klaim }} · {{ $klm->penerimaanSupplier->nomor_penerimaan }}<br>Belum diretur {{ $klm->sisaRetur() }} · Menunggu pengganti {{ $klm->sisaPenggantian() }}</p>
                            @if($klm->bukti_path)
                                <x-ui.berkas jenis="klaim" :id="$klm->id" :path="$klm->bukti_path" label="Bukti klaim" compact />
                            @endif
                        </td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$klm->status === 'selesai' ? 'green' : 'yellow'">{{ ucfirst(str_replace('_', ' ', $klm->status)) }}</x-ui.badge></td>
                    <td class="px-4 py-3">
                        @if($klm->sisaRetur() > 0 && auth()->user()->can('execute-warehouse-operations'))
                            <form method="POST" action="{{ route('gudang.klaim.retur', $klm) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="number" step="0.01" name="qty_retur" value="{{ $klm->sisaRetur() }}" class="w-24 rounded border border-[#E5E7EB] px-2 py-1 text-xs" required>
                                <x-ui.button type="submit" size="sm" variant="danger">Retur Karantina</x-ui.button>
                            </form>
                        @else
                            <span class="text-xs text-[#6B7280]">{{ $klm->returSupplier->pluck('nomor_retur')->implode(', ') ?: 'Diproses' }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-ui.empty-state icon="undo-2" title="Tidak ada klaim atau retur supplier" /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$klaimList" />
    </x-ui.card>
</x-layouts.app>
