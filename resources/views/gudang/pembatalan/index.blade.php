<x-layouts.app
    title="Konfirmasi Pembatalan Penjualan"
    pageTitle="Konfirmasi Pembatalan Penjualan"
    pageDescription="Periksa status pengeluaran barang dan konfirmasi pelepasan alokasi stok oleh Kepala Gudang."
    :breadcrumbs="[['label' => 'Konfirmasi Pembatalan']]"
>
    <x-ui.card :padding="false">
        <x-ui.table :headers="['No. Pembatalan', 'No. Penjualan', 'Pelanggan', 'Alasan', 'Pengaju', 'Status', 'Tindakan']">
            @forelse($pembatalanList as $btl)
                <tr>
                    <td class="px-4 py-3 font-semibold">{{ $btl->nomor_pembatalan }}</td>
                    <td class="px-4 py-3">{{ $btl->penjualan?->nomor_penjualan }}</td>
                    <td class="px-4 py-3">{{ $btl->penjualan?->pelanggan?->nama }}</td>
                    <td class="px-4 py-3 text-xs max-w-xs">{{ $btl->alasan }}</td>
                    <td class="px-4 py-3 text-xs">{{ $btl->pengaju?->name }}</td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$btl->status === 'disetujui' ? 'green' : ($btl->status === 'ditolak' ? 'red' : 'yellow')">{{ ucfirst(str_replace('_', ' ', $btl->status)) }}</x-ui.badge></td>
                    <td class="px-4 py-3">
                        @if($btl->status === 'menunggu_konfirmasi' && auth()->user()->can('manage-warehouse-procurement'))
                            <div class="flex gap-1.5">
                                <form method="POST" action="{{ route('gudang.pembatalan.confirm', $btl) }}">
                                    @csrf
                                    <input type="hidden" name="approve" value="1">
                                    <x-ui.button type="submit" size="sm" variant="primary">Setujui & Lepas Alokasi</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('gudang.pembatalan.confirm', $btl) }}">
                                    @csrf
                                    <input type="hidden" name="approve" value="0">
                                    <x-ui.button type="submit" size="sm" variant="danger">Tolak</x-ui.button>
                                </form>
                            </div>
                        @else
                            <span class="text-xs text-[#6B7280]">{{ $btl->konfirmator?->name ?? '-' }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-ui.empty-state icon="shield-question" title="Tidak ada pengajuan pembatalan" /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$pembatalanList" />
    </x-ui.card>
</x-layouts.app>
