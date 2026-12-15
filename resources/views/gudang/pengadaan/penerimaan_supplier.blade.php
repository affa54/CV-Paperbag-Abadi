<x-layouts.app
    title="Penerimaan Supplier & Inbound QC"
    pageTitle="Penerimaan Bahan dari Supplier"
    pageDescription="Catat bahan baku yang datang dari PO terbuka. Sistem otomatis memisahkan bahan lolos ke stok layak dan bahan gagal ke karantina."
    :breadcrumbs="[['label' => 'Penerimaan Supplier']]"
>
    <div class="space-y-6">
        @forelse($poTerbuka as $po)
            <x-ui.card title="{{ $po->nomor_po }} — {{ $po->supplier?->nama }}" subtitle="Tanggal PO: {{ $po->tanggal_po?->format('d/m/Y') }}">
                <x-slot:actions>
                    <x-ui.badge :variant="$po->status->badgeVariant()">{{ $po->status->label() }}</x-ui.badge>
                </x-slot:actions>
                @foreach($po->detailPo as $line)
                    @foreach($line->detailPenerimaan as $receipt)
                        @if($receipt->qty_datang > $receipt->qty_diperiksa)
                            @php $pending = round($receipt->qty_datang - $receipt->qty_diperiksa, 4); @endphp
                            <p class="font-semibold text-sm">QC lanjutan {{ $receipt->penerimaanSupplier->nomor_penerimaan }} · {{ $line->bahanBaku->nama }} · Sisa {{ $pending }}</p>
                            @can('execute-warehouse-operations')
                                <form method="POST" enctype="multipart/form-data" action="{{ route('gudang.penerimaan-supplier.store',$po) }}" class="my-3 flex flex-wrap gap-3 items-end">
                                    @csrf
                                    <input type="hidden" name="lanjutan_id" value="{{ $receipt->id }}">
                                    <input type="hidden" name="tanggal_terima" value="{{ $receipt->penerimaanSupplier->tanggal_terima->toDateString() }}">
                                    <input type="hidden" name="items[0][detail_po_id]" value="{{ $line->id }}">
                                    <input type="hidden" name="items[0][qty_datang]" value="{{ $pending }}">
                                    <input type="hidden" name="items[0][qty_diperiksa]" value="{{ $pending }}">
                                    <x-ui.input label="Lolos" type="number" step="0.0001" min="0" name="items[0][qty_lolos]" required />
                                    <x-ui.input label="Gagal" type="number" step="0.0001" min="0" name="items[0][qty_gagal]" required />
                                    <x-ui.input label="Alasan jika gagal" name="items[0][catatan_qc]" />
                <x-ui.input label="Bukti klaim bila gagal (maks. 4 MB)" type="file" name="items[0][bukti_file]" accept=".jpg,.jpeg,.png,.webp,.pdf" />
                                    <x-ui.button type="submit">Periksa sisa</x-ui.button>
                                </form>
                            @endcan
                        @endif
                    @endforeach
                @endforeach
                @can('execute-warehouse-operations')
                    <form method="POST" enctype="multipart/form-data" action="{{ route('gudang.penerimaan-supplier.store', $po) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <x-ui.input label="Tanggal Terima" name="tanggal_terima" type="date" :value="now()->toDateString()" required />
                            <x-ui.input label="No. Surat Jalan Supplier" name="nomor_surat_jalan_supplier" />
                            <x-ui.select
                                label="Pengganti Klaim? (Opsional)"
                                name="klaim_supplier_id"
                                placeholder="Penerimaan Reguler"
                                :options="$po->klaimSupplier->filter(fn($k) => $k->sisaPenggantian() > 0)->mapWithKeys(fn($k) => [$k->id=>$k->nomor_klaim.' · '.$k->bahanBaku->nama.' · '.$k->sisaPenggantian()])->toArray()"
                            />
                        </div>

                        @foreach($po->detailPo as $idx => $det)
                            @php $sisa = max(0, (float) $det->qty_dipesan - (float) $det->qty_diterima_lolos); @endphp
                            <div
                        x-data="{ datang: 0, periksa: 0, lolos: 0, get gagal() { return Math.max(0, this.periksa - this.lolos).toFixed(4) } }"
                                class="p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] grid grid-cols-1 sm:grid-cols-5 gap-3 items-end text-xs"
                            >
                                <input type="hidden" name="items[{{ $idx }}][detail_po_id]" value="{{ $det->id }}">
                                <div class="sm:col-span-2">
                                    <p class="font-bold text-sm text-[#253047]">{{ $det->bahanBaku?->nama }}</p>
                                    <p class="text-[#6B7280] mt-0.5">Dipesan: {{ $det->qty_dipesan }} | Sudah Lolos: {{ $det->qty_diterima_lolos }} | Sisa: {{ $sisa }}</p>
                                </div>
                                <x-ui.input label="Jumlah Datang" name="items[{{ $idx }}][qty_datang]" type="number" step="0.01" x-model.number="datang" required />
                        <x-ui.input label="Diperiksa" name="items[{{ $idx }}][qty_diperiksa]" type="number" min="0" x-bind:max="datang" step="0.0001" x-model.number="periksa" required />
                                <x-ui.input label="Jumlah Lolos" name="items[{{ $idx }}][qty_lolos]" type="number" step="0.0001" min="0" x-bind:max="periksa" x-model.number="lolos" required />
                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium text-[#253047]">Gagal (Karantina)</label>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][qty_gagal]" :value="gagal" readonly class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2 text-sm font-bold text-[#DC2626]">
                                </div>
                        <x-ui.select label="Lokasi bahan layak" name="items[{{ $idx }}][lokasi_penyimpanan_id]" placeholder="Lokasi bawaan" :options="$lokasiBahan->pluck('nama','id')->all()" />
                        <x-ui.input label="Kondisi" name="items[{{ $idx }}][kondisi]" />
                        <x-ui.input label="Alasan bila gagal" name="items[{{ $idx }}][catatan_qc]" x-bind:required="gagal > 0" />
                <x-ui.input label="Bukti klaim bila gagal (maks. 4 MB)" type="file" name="items[{{ $idx }}][bukti_file]" accept=".jpg,.jpeg,.png,.webp,.pdf" />
                            </div>
                        @endforeach

                        <x-ui.button type="submit" variant="primary" icon="clipboard-check">Simpan Penerimaan Bahan</x-ui.button>
                    </form>
                @endcan
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state icon="clipboard-check" title="Tidak ada PO yang menunggu penerimaan" /></x-ui.card>
        @endforelse
    </div>
</x-layouts.app>
