<x-layouts.app
    title="Rekomendasi Pengadaan & Restock"
    pageTitle="Rekomendasi Pengadaan Bahan & Restock Produk"
    pageDescription="Dasar perhitungan stok tersedia, batas minimum, dan kebutuhan SPK aktif. Rekomendasi tidak otomatis membuat PR atau SPK."
    :breadcrumbs="[['label' => 'Rekomendasi Pengadaan']]"
>
    <div class="space-y-6">
        <x-ui.card title="Rekomendasi Pengadaan Bahan Baku (Untuk Kepala Gudang)" :padding="false">
            <x-ui.table :headers="['Kode', 'Nama Bahan', 'Stok Tersedia', 'Minimum', 'Sisa kebutuhan SPK', 'PO terbuka', 'Lead Time', 'Saran Pembelian']">
                @forelse($rekomendasiBahan as $b)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $b->kode_bahan }}</td>
                        <td class="px-4 py-3 font-medium">{{ $b->nama }}</td>
                        <td class="px-4 py-3 text-[#DC2626] font-semibold">{{ number_format((float) $b->stok_tersedia_live, 2, ',', '.') }} {{ $b->satuan?->kode }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $b->stok_minimum, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $b->kebutuhan_spk_live, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ number_format($b->po_terbuka,2,',','.') }}</td>
                        <td class="px-4 py-3">{{ $b->lead_time_hari }} hari</td>
                        <td class="px-4 py-3 font-bold text-[#333E5B]">{{ number_format((float) $b->saran_beli, 2, ',', '.') }} {{ $b->satuan?->kode }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-ui.empty-state icon="check-circle-2" title="Seluruh stok bahan baku mencukupi" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

        <x-ui.card title="Rekomendasi Produksi RESTOCK Barang Jadi (Untuk Kepala Produksi)" :padding="false">
            <x-ui.table :headers="['Kode Produk', 'Nama Produk', 'Stok Tersedia', 'Minimum', 'Saran Produksi RESTOCK']">
                @forelse($rekomendasiProduk as $p)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $p->kode_produk }}</td>
                        <td class="px-4 py-3 font-medium">{{ $p->nama }}</td>
                        <td class="px-4 py-3 text-[#DC2626] font-semibold">{{ number_format($p->stok_tersedia_live) }} pcs</td>
                        <td class="px-4 py-3">{{ number_format($p->stok_minimum) }} pcs</td>
                        <td class="px-4 py-3 font-bold text-[#333E5B]">{{ number_format($p->saran_restock) }} pcs<p class="text-xs font-normal">{{ $p->dalam_produksi }} pcs dalam SPK aktif</p>
                            @if($p->saran_restock && auth()->user()->can('manage-spk'))
                                <a class="underline" href="{{ route('produksi.spk.index', ['produk'=>$p->id, 'jumlah'=>$p->saran_restock]) }}">Tinjau restock</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-ui.empty-state icon="check-circle-2" title="Seluruh stok produk Ready Stock di atas batas minimum" /></td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>
    </div>
</x-layouts.app>
