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

            <p class="text-sm mb-3">Lolos akhir SPK {{ $st->spkProduksi->jumlah_selesai_baik }} pcs · Diajukan oleh {{ $st->pengaju?->name }} {{ $st->catatan_produksi }}</p>
                @if($st->status === 'menunggu_gudang' && auth()->user()->can('execute-warehouse-operations'))
                    <form data-confirm="Konfirmasi jumlah fisik dan lokasi penyimpanan?" method="POST" action="{{ route('gudang.penerimaan-hasil.confirm', $st) }}" class="space-y-4">
                        @csrf
                        @foreach($st->detailSerahTerima as $idx => $det)
                            <div x-data="{ diterima: {{ (int)$det->qty_diajukan }} }" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                                <input type="hidden" name="items[{{ $idx }}][detail_serah_terima_id]" value="{{ $det->id }}">
                                <div>
                                    <p class="text-xs text-[#6B7280]">Jumlah Diajukan (Lolos Pra-Packing)</p>
                                    <p class="text-sm font-bold">{{ number_format($det->qty_diajukan) }} pcs</p>
                            <p class="text-sm" x-text="'Selisih ' + ({{ (int)$det->qty_diajukan }} - diterima) + ' pcs'"></p>
                                </div>
                                <x-ui.input label="Jumlah Fisik Diterima" name="items[{{ $idx }}][qty_diterima]" type="number" x-model.number="diterima" min="0" :max="$det->qty_diajukan" :value="$det->qty_diajukan" suffix="pcs" required />
                                <x-ui.select label="Lokasi Simpan" placeholder="Lokasi bawaan sesuai jenis" name="items[{{ $idx }}][lokasi_penyimpanan_id]" :options="$lokasiJadi->pluck('nama', 'id')->toArray()" />
                            </div>
                        @endforeach
                        <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
                            <div class="flex-1"><x-ui.input label="Catatan penerimaan (wajib jika ada selisih)" name="catatan_gudang" /></div>
                            <x-ui.button type="submit" variant="primary" icon="package-check">Konfirmasi Penerimaan Hasil</x-ui.button>
                        </div>
                    </form>
            @else
                @foreach($st->detailSerahTerima as $line)
                    <p class="text-sm mb-2">Diajukan {{ $line->qty_diajukan }} pcs
                        @if($st->status === 'diterima_gudang')
                            · Diterima {{ $line->qty_diterima }} · Selisih {{ $line->qty_selisih }} · {{ $line->lokasiPenyimpanan?->nama }}
                        @endif
                    </p>
                @endforeach
                <p class="text-sm">{{ $st->penerima?->name }} {{ $st->catatan_gudang }}</p>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state icon="package-check" title="Belum ada antrean serah terima hasil produksi" /></x-ui.card>
        @endforelse
        <x-ui.pagination :paginator="$serahTerima" />
    </div>
</x-layouts.app>
