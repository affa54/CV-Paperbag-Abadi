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
                    <td class="px-4 py-3">{{ $btl->penjualan->nomor_penjualan }}
                        <p class="text-xs mt-1">Alokasi aktif {{ (int) $btl->penjualan->alokasiStok->where('status','aktif')->sum('qty_dialokasikan') }} pcs</p>
                        <p class="text-xs">{{ $btl->penjualan->pengeluaranBarang->contains('status','dikonfirmasi') ? 'Sudah keluar' : 'Belum keluar' }}</p>
                    </td>
                    <td class="px-4 py-3">{{ $btl->penjualan->namaPemesan() }}</td>
                    <td class="px-4 py-3 text-xs max-w-xs">{{ $btl->alasan }}</td>
                    <td class="px-4 py-3 text-xs">{{ $btl->pengaju?->name }}</td>
                    <td class="px-4 py-3"><x-ui.badge :variant="$btl->status === 'disetujui' ? 'green' : ($btl->status === 'ditolak' ? 'red' : 'yellow')">{{ ucfirst(str_replace('_', ' ', $btl->status)) }}</x-ui.badge></td>
                    <td class="px-4 py-3">
                        @if($btl->status === 'menunggu_konfirmasi' && auth()->user()->can('manage-warehouse-procurement'))
                            <form method="POST" class="space-y-2 min-w-48" data-confirm="Simpan keputusan pembatalan ini?" action="{{ route('gudang.pembatalan.confirm', $btl) }}">
                                @csrf
                                <x-ui.input label="Catatan keputusan" name="catatan_konfirmasi" />
                                <div class="flex flex-wrap gap-2">
                                    <x-ui.button type="submit" name="approve" value="1" size="sm">Setujui dan lepas alokasi</x-ui.button>
                                    <x-ui.button type="submit" name="approve" value="0" size="sm" variant="secondary">Tolak</x-ui.button>
                                </div>
                            </form>
                        @else
                            <span class="text-xs text-[#6B7280]">{{ $btl->konfirmator?->name ?? '-' }}</span>
                            <p class="text-xs">{{ $btl->dikonfirmasi_at?->format('d/m/Y H:i') }} {{ $btl->catatan_konfirmasi }}</p>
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
