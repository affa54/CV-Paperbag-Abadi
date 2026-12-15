<x-layouts.app
    title="Pengembalian Bahan"
    pageTitle="Penerimaan Pengembalian Sisa Bahan"
    pageDescription="Periksa kondisi fisik sisa bahan yang dikembalikan dari Produksi."
    :breadcrumbs="[['label' => 'Pengembalian Bahan']]"
>
    <div class="space-y-6">
        @forelse($pengembalian as $kmb)
            <x-ui.card title="{{ $kmb->nomor_pengembalian }} — {{ $kmb->spkProduksi?->nomor_spk }}" subtitle="Diajukan oleh: {{ $kmb->pengaju?->name }}">
                <x-slot:actions>
                    <x-ui.badge :variant="$kmb->status === 'dikonfirmasi' ? 'green' : 'yellow'">{{ ucfirst(str_replace('_', ' ', $kmb->status)) }}</x-ui.badge>
                </x-slot:actions>

                @if($kmb->status === 'menunggu_konfirmasi' && auth()->user()->can('execute-warehouse-operations'))
                    <form method="POST" action="{{ route('gudang.pengembalian-bahan.confirm', $kmb) }}" class="space-y-4">
                        @csrf
                        @foreach($kmb->detailPengembalian as $idx => $det)
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                                <input type="hidden" name="items[{{ $idx }}][detail_pengembalian_bahan_id]" value="{{ $det->id }}">
                                <div>
                                    <p class="text-xs font-semibold">{{ $det->bahanBaku?->nama }}</p>
                                    <p class="text-[11px] text-[#6B7280]">Diajukan: {{ $det->qty_diajukan }} {{ $det->bahanBaku?->satuan?->kode }}</p>
                                </div>
                                <x-ui.input label="Jumlah Layak" name="items[{{ $idx }}][qty_layak]" type="number" step="0.01" :value="$det->qty_diajukan" required />
                                <x-ui.input label="Jumlah Rusak" name="items[{{ $idx }}][qty_rusak]" type="number" step="0.01" value="0" required />
                                <x-ui.select label="Lokasi Simpan" name="items[{{ $idx }}][lokasi_penyimpanan_id]" :options="$lokasiBahan->pluck('nama', 'id')->toArray()" />
                            </div>
                        @endforeach
                        <div class="flex gap-3 items-end">
                            <div class="flex-1"><x-ui.input label="Catatan Gudang" name="catatan_gudang" /></div>
                            <x-ui.button type="submit" variant="primary">Konfirmasi Penerimaan Bahan</x-ui.button>
                        </div>
                    </form>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state icon="package-plus" title="Belum ada pengajuan pengembalian bahan" /></x-ui.card>
        @endforelse
    </div>
</x-layouts.app>
