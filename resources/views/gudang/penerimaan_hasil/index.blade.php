<x-layouts.app
    title="Penerimaan Hasil Produksi"
    pageTitle="Penerimaan Hasil Produksi"
    pageDescription="Periksa dan terima hasil produksi yang telah lolos QC Pra-Packing ke persediaan Gudang."
    :breadcrumbs="[['label' => 'Penerimaan Hasil Produksi']]"
>
    <div class="space-y-6">
        @forelse($serahTerima as $st)
            <x-ui.card title="{{ $st->nomor_serah_terima }} — {{ $st->spkProduksi?->nomor_spk }} ({{ strtoupper($st->spkProduksi?->jenis_spk ?? '') }})" subtitle="Produk: {{ $st->spkProduksi?->nama_produk_snapshot }}">
                <x-slot:actions>
                    <x-ui.badge :variant="$st->status === 'diterima_gudang' ? 'green' : 'yellow'">{{ ucfirst(str_replace('_', ' ', $st->status)) }}</x-ui.badge>
                </x-slot:actions>

                @if($st->status === 'menunggu_gudang' && auth()->user()->can('execute-warehouse-operations'))
                    <form method="POST" action="{{ route('gudang.penerimaan-hasil.confirm', $st) }}" class="space-y-4">
                        @csrf
                        @foreach($st->detailSerahTerima as $idx => $det)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                                <input type="hidden" name="items[{{ $idx }}][detail_serah_terima_id]" value="{{ $det->id }}">
                                <div>
                                    <p class="text-xs text-[#6B7280]">Jumlah Diajukan (Lolos Pra-Packing)</p>
                                    <p class="text-sm font-bold">{{ number_format($det->qty_diajukan) }} pcs</p>
                                </div>
                                <x-ui.input label="Jumlah Fisik Diterima" name="items[{{ $idx }}][qty_diterima]" type="number" :value="$det->qty_diajukan" suffix="pcs" required />
                                <x-ui.select label="Lokasi Simpan" name="items[{{ $idx }}][lokasi_penyimpanan_id]" :options="$lokasiJadi->pluck('nama', 'id')->toArray()" />
                            </div>
                        @endforeach
                        <div class="flex gap-3 items-end">
                            <div class="flex-1"><x-ui.input label="Catatan Penerimaan Gudang" name="catatan_gudang" /></div>
                            <x-ui.button type="submit" variant="primary" icon="package-check">Konfirmasi Penerimaan Hasil</x-ui.button>
                        </div>
                    </form>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state icon="package-check" title="Belum ada antrean serah terima hasil produksi" /></x-ui.card>
        @endforelse
    </div>
</x-layouts.app>
