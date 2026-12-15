<x-layouts.app
    title="Permintaan Produksi Custom"
    pageTitle="Permintaan Produksi dari Penjualan"
    pageDescription="Periksa pesanan Custom yang masuk dari Penjualan. Klik Setujui lalu Terbitkan SPK."
    :breadcrumbs="[['label' => 'Permintaan Custom']]"
>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($permintaan as $req)
            @php $penjualan = $req->detailPenjualan?->penjualan; $rev = $req->revisiCustom; @endphp
            <x-ui.card>
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div>
                        <p class="text-xs font-semibold text-[#6B7280]">{{ $req->nomor_permintaan }} • {{ $penjualan?->nomor_penjualan }}</p>
                        <h3 class="text-base font-bold text-[#253047] mt-0.5">{{ $rev?->jenis_produk }}</h3>
                        <p class="text-xs text-[#6B7280]">Pelanggan: {{ $penjualan?->pelanggan?->nama }}</p>
                    </div>
                    <x-ui.badge :variant="$req->status === 'disetujui' ? 'green' : ($req->status === 'ditolak' ? 'red' : 'yellow')">
                        {{ ucfirst(str_replace('_', ' ', $req->status)) }}
                    </x-ui.badge>
                </div>
                @if($design = $rev?->desainSah())
                    <p>Spesifikasi v{{ $rev->versi }} · Desain sah v{{ $design->versi_desain }}</p>
                    <x-ui.berkas jenis="desain" :id="$design->id" :path="$design->file_path" :label="$design->nama_file_asli" />
                @else
                    <p class="text-sm text-amber-800">Desain atau bukti belum tersedia untuk validasi.</p>
                @endif
                <p class="text-sm mb-3">{{ $req->catatan_validasi }}</p>
                <div class="grid grid-cols-3 gap-2 p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] text-xs mb-4">
                    <div><span class="text-[#6B7280] block">Ukuran</span><strong>{{ $rev?->panjang_cm }}×{{ $rev?->lebar_cm }}×{{ $rev?->tinggi_cm }} cm</strong></div>
                    <div><span class="text-[#6B7280] block">Jumlah</span><strong>{{ number_format($req->jumlah_target) }} pcs</strong></div>
                    <div><span class="text-[#6B7280] block">Target Selesai</span><strong>{{ $req->target_selesai?->format('d/m/Y') ?? '-' }}</strong></div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    @if($req->status === 'menunggu_validasi' && auth()->user()->can('manage-spk'))
                        <form method="POST" action="{{ route('produksi.permintaan.validate', $req) }}">
                            @csrf
                            <input type="hidden" name="decision" value="disetujui">
                            <x-ui.button type="submit" size="sm" variant="primary" icon="check">1. Setujui Kebutuhan</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('produksi.permintaan.validate', $req) }}">
                            @csrf
                            <x-ui.input label="Alasan pengembalian atau penolakan" name="catatan_validasi" required />
                            <x-ui.button type="submit" name="decision" value="dikembalikan" size="sm" variant="secondary">Kembalikan ke Penjualan</x-ui.button>
                            <x-ui.button type="submit" name="decision" value="ditolak" size="sm" variant="danger">Tolak kebutuhan</x-ui.button>
                        </form>
                    @elseif($req->status === 'disetujui' && ! $req->spkProduksi && auth()->user()->can('manage-spk'))
                        <x-ui.button size="sm" variant="accent" icon="clipboard-list" x-data="" x-on:click="$dispatch('open-modal', 'modal-terbit-spk-{{ $req->id }}')">
                            2. Terbitkan SPK Sekarang
                        </x-ui.button>
                    @elseif($req->spkProduksi)
                        <x-ui.button :href="route('produksi.spk.show', $req->spkProduksi)" size="sm" variant="secondary" icon="arrow-right">
                            Buka {{ $req->spkProduksi->nomor_spk }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        @empty
            <div class="md:col-span-2">
                <x-ui.card><x-ui.empty-state icon="inbox" title="Belum ada permintaan produksi custom" /></x-ui.card>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $permintaan->links() }}</div>

    @foreach($permintaan as $req)
        @if($req->status === 'disetujui' && ! $req->spkProduksi)
            <x-ui.modal name="modal-terbit-spk-{{ $req->id }}" title="Terbitkan SPK Custom ({{ $req->nomor_permintaan }})" maxWidth="lg">
                <form method="POST" action="{{ route('produksi.permintaan.terbitkan-spk', $req) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.select label="Prioritas Pengerjaan" name="prioritas" :options="['rendah' => 'Rendah', 'normal' => 'Normal', 'tinggi' => 'Tinggi', 'mendesak' => 'Mendesak (Urgent)']" selected="normal" required />
                        <x-ui.input label="Tanggal Target Selesai" name="tanggal_target_selesai" type="date" :value="$req->target_selesai?->toDateString() ?? now()->addDays(7)->toDateString()" required />
                    </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-[#253047]">Centang Tahapan yang Diperlukan</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($tahapMaster as $thp)
                                <label class="flex items-center gap-2.5 p-2.5 rounded-lg border border-[#E5E7EB] bg-[#F6F7FB] text-xs cursor-pointer">
                                    <input type="checkbox" name="tahap_ids[]" value="{{ $thp->id }}" @checked($thp->wajib_default || $thp->kode_tahap === 'PENCETAKAN') class="rounded border-[#E5E7EB] text-[#333E5B]">
                                    <span>{{ $thp->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <x-ui.input label="Catatan / Instruksi Kerja (Opsional)" name="instruksi_kerja" />
                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-terbit-spk-{{ $req->id }}')">Batal</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Terbitkan SPK</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endif
    @endforeach
</x-layouts.app>
