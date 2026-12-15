<x-layouts.app
    title="Picking, Packing & Dispatch"
    pageTitle="Penyiapan & Pengeluaran Barang"
    pageDescription="Ikuti langkah berurutan: 1) Ambil & Kemas Barang, lalu 2) Keluarkan Barang & Cetak Surat Jalan."
    :breadcrumbs="[['label' => 'Picking, Packing & Dispatch']]"
>
    <div class="space-y-6">
        @forelse($penyiapanList as $siap)
            @php
                $stepSiap = match ($siap->status) {
                    'selesai' => 4,
                    'siap_dikeluarkan' => 2,
                    default => 1,
                };
            @endphp

            <x-ui.card title="{{ $siap->nomor_penyiapan }} — {{ $siap->penjualan?->nomor_penjualan }}" subtitle="Pelanggan: {{ $siap->penjualan?->namaPemesan() }} • {{ $siap->penjualan?->metode_penyerahan === 'dikirim' ? 'Dikirim' : 'Ambil Sendiri' }}">
                <x-slot:actions>
                    <x-ui.badge :variant="$siap->status === 'selesai' ? 'green' : ($siap->status === 'siap_dikeluarkan' ? 'blue' : 'yellow')">
                        {{ ucfirst(str_replace('_', ' ', $siap->status)) }}
                    </x-ui.badge>
                    @foreach($siap->pengeluaranBarang as $klr)
                        <x-ui.button :href="route('gudang.surat-jalan.pdf', $klr)" size="sm" variant="secondary" icon="file-down">
                            Cetak Surat Jalan ({{ $klr->nomor_surat_jalan }})
                        </x-ui.button>
                    @endforeach
                </x-slot:actions>

                @if($jadwal = $siap->penjualan->tanggal_disepakati)
                    <p class="mb-2 font-semibold text-sm">Jadwal penyerahan · {{ $jadwal->format('d/m/Y') }}</p>
                @endif
                @if($siap->penjualan->metode_penyerahan === 'dikirim' && ($tujuan = $siap->penjualan->tujuan()))
                    <p class="mb-4 break-words text-sm"><strong>{{ $tujuan->nama_penerima }}</strong> · {{ $tujuan->tujuan() }}</p>
                @endif

                <div class="mb-4 grid grid-cols-3 gap-2 text-xs">
                    <div class="px-3 py-2 rounded-lg border {{ $stepSiap === 1 ? 'bg-[#333E5B] text-white border-[#333E5B] font-semibold' : ($stepSiap > 1 ? 'bg-green-50 text-[#16A34A] border-green-200' : 'bg-[#F6F7FB] border-[#E5E7EB]') }}">
                        1. Ambil & Kemas Barang
                    </div>
                    <div class="px-3 py-2 rounded-lg border {{ $stepSiap === 2 ? 'bg-[#333E5B] text-white border-[#333E5B] font-semibold' : ($stepSiap > 2 ? 'bg-green-50 text-[#16A34A] border-green-200' : 'bg-[#F6F7FB] border-[#E5E7EB] text-[#6B7280]') }}">
                        2. Keluarkan & Terbitkan Surat Jalan
                    </div>
                    <div class="px-3 py-2 rounded-lg border {{ $stepSiap > 3 ? 'bg-green-50 text-[#16A34A] border-green-200 font-semibold' : 'bg-[#F6F7FB] border-[#E5E7EB] text-[#6B7280]' }}">
                        3. Selesai Dikeluarkan
                    </div>
                </div>

                @if(in_array($siap->status, ['menunggu_picking', 'picking', 'packing']) && auth()->user()->can('execute-warehouse-operations'))
                    <form method="POST" action="{{ route('gudang.penyiapan.picking-packing', $siap) }}" class="space-y-3">
                        @csrf
                        @foreach($siap->detailPenyiapan as $idx => $det)
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                                <input type="hidden" name="items[{{ $idx }}][detail_penyiapan_id]" value="{{ $det->id }}">
                                <div class="text-xs">
                                    <p class="font-semibold">{{ $det->detailPenjualan?->nama_item_snapshot }}</p>
                                    <p class="text-[#6B7280]">Lokasi: {{ $det->persediaan?->lokasiPenyimpanan?->nama }} • Perlu: {{ $det->qty_diperlukan }} pcs</p>
                                </div>
                                <x-ui.input label="Qty Diambil" name="items[{{ $idx }}][qty_diambil]" type="number" :value="$det->qty_diperlukan" suffix="pcs" required />
                                <x-ui.input label="Qty Dikemas" name="items[{{ $idx }}][qty_dikemas]" type="number" :value="$det->qty_diperlukan" suffix="pcs" required />
                                <x-ui.input label="Kondisi Kemasan" name="items[{{ $idx }}][kondisi_kemasan]" value="Baik & Rapi" />
                        @foreach(['checklist_picking' => 'Sudah diambil', 'checklist_packing' => 'Sudah dikemas'] as $key => $label)
                            <label class="text-sm">
                                <input type="hidden" name="items[{{ $idx }}][{{ $key }}]" value="0">
                                <input type="checkbox" name="items[{{ $idx }}][{{ $key }}]" value="1" @checked($det->$key)> {{ $label }}
                            </label>
                        @endforeach
                            </div>
                        @endforeach
                        <x-ui.button type="submit" variant="primary" size="sm">Selesaikan Ambil & Kemas Barang</x-ui.button>
                    </form>
            @elseif($siap->status === 'siap_dikeluarkan' && \App\Services\PaymentTerms::blocker($siap->penjualan, true))
                <x-ui.alert type="warning">Tahan pengeluaran. Minta Admin Penjualan memeriksa syarat pembayaran dan verifikasi pelunasan.</x-ui.alert>
                @elseif($siap->status === 'siap_dikeluarkan' && auth()->user()->can('execute-warehouse-operations'))
                    <form method="POST" action="{{ route('gudang.penyiapan.dispatch', $siap) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end p-4 rounded-xl bg-blue-50/60 border border-blue-200">
                        @csrf
                        <x-ui.input label="Tanggal Keluar" name="tanggal_keluar" type="date" :value="now()->toDateString()" required />
                        <x-ui.input label="Pihak Penerima dari Gudang" name="pihak_penerima_gudang" placeholder="Nama kurir / pelanggan" required />
                        <x-ui.input label="Supir / Ekspedisi" name="supir_atau_kurir" />
                        <x-ui.button type="submit" variant="primary" icon="truck">Keluarkan & Terbitkan Surat Jalan</x-ui.button>
                    </form>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state icon="scan-barcode" title="Belum ada antrean penyiapan barang" /></x-ui.card>
        @endforelse
        <x-ui.pagination :paginator="$penyiapanList" />
    </div>
</x-layouts.app>
