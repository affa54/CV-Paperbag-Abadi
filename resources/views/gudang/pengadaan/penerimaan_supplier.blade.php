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

                @can('execute-warehouse-operations')
                    <form method="POST" action="{{ route('gudang.penerimaan-supplier.store', $po) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <x-ui.input label="Tanggal Terima" name="tanggal_terima" type="date" :value="now()->toDateString()" required />
                            <x-ui.input label="No. Surat Jalan Supplier" name="nomor_surat_jalan_supplier" />
                            <x-ui.select
                                label="Pengganti Klaim? (Opsional)"
                                name="klaim_supplier_id"
                                placeholder="Penerimaan Reguler"
                                :options="$po->klaimSupplier->where('status', '!=', 'selesai')->pluck('nomor_klaim', 'id')->toArray()"
                            />
                        </div>

                        @foreach($po->detailPo as $idx => $det)
                            @php $sisa = max(0, (float) $det->qty_dipesan - (float) $det->qty_diterima_lolos); @endphp
                            <div
                                x-data="{ datang: {{ $sisa }}, lolos: {{ $sisa }}, get gagal() { return Math.max(0, Number(this.datang || 0) - Number(this.lolos || 0)); } }"
                                class="p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] grid grid-cols-1 sm:grid-cols-5 gap-3 items-end text-xs"
                            >
                                <input type="hidden" name="items[{{ $idx }}][detail_po_id]" value="{{ $det->id }}">
                                <div class="sm:col-span-2">
                                    <p class="font-bold text-sm text-[#253047]">{{ $det->bahanBaku?->nama }}</p>
                                    <p class="text-[#6B7280] mt-0.5">Dipesan: {{ $det->qty_dipesan }} | Sudah Lolos: {{ $det->qty_diterima_lolos }} | Sisa: {{ $sisa }}</p>
                                </div>
                                <x-ui.input label="Jumlah Datang" name="items[{{ $idx }}][qty_datang]" type="number" step="0.01" x-model.number="datang" required />
                                <input type="hidden" name="items[{{ $idx }}][qty_diperiksa]" :value="datang">
                                <x-ui.input label="Jumlah Lolos" name="items[{{ $idx }}][qty_lolos]" type="number" step="0.01" x-model.number="lolos" required />
                                <div class="space-y-1.5">
                                    <label class="block text-sm font-medium text-[#253047]">Gagal (Karantina)</label>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][qty_gagal]" :value="gagal" readonly class="w-full rounded-lg border border-[#E5E7EB] bg-white px-3 py-2 text-sm font-bold text-[#DC2626]">
                                </div>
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
