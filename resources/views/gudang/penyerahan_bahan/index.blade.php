<x-layouts.app
    title="Penyerahan Bahan Produksi"
    pageTitle="Penyerahan Bahan Produksi"
    pageDescription="Antrean permintaan bahan baku dari Kepala Produksi. Mendukung penyerahan sebagian tanpa mengetik ulang data."
    :breadcrumbs="[['label' => 'Penyerahan Bahan']]"
>
    <div class="space-y-6">
        @forelse($permintaan as $req)
            <x-ui.card title="{{ $req->nomor_permintaan }} — SPK {{ $req->spkProduksi?->nomor_spk }}" subtitle="Dibutuhkan: {{ $req->tanggal_dibutuhkan?->format('d/m/Y') }}">
                <x-slot:actions>
                    <x-ui.badge :variant="$req->status === 'terpenuhi' ? 'green' : 'yellow'">{{ ucfirst(str_replace('_', ' ', $req->status)) }}</x-ui.badge>
                </x-slot:actions>

                @if(in_array($req->status, ['menunggu_gudang', 'diserahkan_sebagian']) && auth()->user()->can('execute-warehouse-operations'))
                    <form method="POST" action="{{ route('gudang.penyerahan-bahan.store', $req) }}" class="space-y-4">
                        @csrf
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs border border-[#E5E7EB]">
                                <thead class="bg-[#F6F7FB]">
                                    <tr>
                                        <th class="p-2.5 text-left">Bahan Baku</th>
                                        <th class="p-2.5 text-right">Diminta</th>
                                        <th class="p-2.5 text-right">Sudah Diserahkan</th>
                                        <th class="p-2.5 text-right">Sisa</th>
                                        <th class="p-2.5 text-right">Jumlah Diserahkan Sekarang</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E5E7EB]">
                                    @foreach($req->detailPermintaan as $idx => $det)
                                        @php $sisa = max(0, (float) $det->qty_diminta - (float) $det->qty_diserahkan); @endphp
                                        <tr>
                                            <td class="p-2.5 font-medium">{{ $det->bahanBaku?->nama }}@foreach($det->bahanBaku?->itemPersediaan?->persediaan ?? [] as $balance)
                        <p class="text-xs font-normal">{{ $balance->lokasiPenyimpanan->nama }} · tersedia {{ $balance->stok_tersedia }} {{ $det->satuan?->kode }}</p>
                    @endforeach</td>
                                            <td class="p-2.5 text-right">{{ $det->qty_diminta }} {{ $det->satuan?->kode }}</td>
                                            <td class="p-2.5 text-right">{{ $det->qty_diserahkan }}</td>
                                            <td class="p-2.5 text-right font-semibold">{{ $sisa }}</td>
                                            <td class="p-2.5 text-right">
                                                <input type="hidden" name="items[{{ $idx }}][detail_permintaan_bahan_id]" value="{{ $det->id }}">
                                                <input type="number" step="0.01" min="0" max="{{ $sisa }}" name="items[{{ $idx }}][qty_diserahkan]" value="{{ $sisa }}" class="w-28 rounded border border-[#E5E7EB] px-2 py-1 text-right">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                            <x-ui.input label="Diterima Oleh (Produksi)" name="diterima_oleh_nama" required />
                            <x-ui.input label="Catatan Penyerahan" name="catatan" />
                            <x-ui.button type="submit" variant="primary" icon="check">Konfirmasi Penyerahan Bahan</x-ui.button>
                        </div>
                    </form>
                @else
                    <p class="text-xs text-[#6B7280]">Riwayat penyerahan: {{ $req->penyerahanBahan->pluck('nomor_penyerahan')->implode(', ') ?: 'Belum ada' }}</p>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state icon="package-minus" title="Tidak ada antrean permintaan bahan" /></x-ui.card>
        @endforelse
        {{ $permintaan->links() }}
    </div>
</x-layouts.app>
