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
                @if($rev->memengaruhi_produksi && $rev->bukti_perubahan_path)
                    <p class="text-sm my-2"><strong>Revisi v{{ $rev->versi }}</strong> · {{ $req->catatan_penjualan }}</p>
                    @if($rev->bukti_perubahan_path)<x-ui.berkas jenis="perubahan" :id="$rev->id" :path="$rev->bukti_perubahan_path" label="Permintaan pelanggan" />@endif
                    @if(!$rev->is_aktif && $req->status === 'menunggu_validasi')
                        @php($original = $req->detailPenjualan->revisiAktif)
                        <p class="text-sm">Acuan v{{ $original->versi }} · {{ $original->jumlah_pcs }} tas · {{ $original->panjang_cm }} × {{ $original->lebar_cm }} × {{ $original->tinggi_cm }} cm · {{ $original->spesifikasi_bahan }}. SPK belum terbit.</p>
                    @endif
                @endif
                <p class="text-sm">{{ collect([$rev->spesifikasi_bahan, $rev->warna, $rev->cetakan, $rev->tali, $rev->finishing])->filter()->join(' · ') }}</p>
                @if($design = $rev?->desainSah(true))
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
                        @if($rev->memengaruhi_produksi && $rev->bukti_perubahan_path)
                            <form method="POST" class="space-y-3" action="{{ route('produksi.permintaan.validate', $req) }}">
                                @csrf
                                <x-ui.input name="catatan_validasi" label="Pertimbangan perubahan" required />
                                <x-ui.button type="submit" name="decision" value="disetujui">Setujui revisi</x-ui.button>
                                <x-ui.button type="submit" name="decision" value="ditolak" variant="secondary">Tolak revisi</x-ui.button>
                            </form>
                        @else
                        <div class="w-full space-y-3">
                            <form method="POST" action="{{ route('produksi.permintaan.validate', $req) }}">
                                @csrf
                                <input type="hidden" name="decision" value="disetujui">
                                <x-ui.button type="submit" size="sm" variant="primary" icon="check">1. Setujui Kebutuhan</x-ui.button>
                            </form>
                            <details class="rounded-xl border border-[#E5E7EB] bg-[#F6F7FB] p-3 text-xs">
                                <summary class="cursor-pointer font-semibold text-[#6B7280] hover:text-[#253047]">
                                    Opsi lain: Kembalikan atau tolak permintaan
                                </summary>
                                <form method="POST" action="{{ route('produksi.permintaan.validate', $req) }}" class="mt-3 space-y-2.5">
                                    @csrf
                                    <x-ui.input label="Alasan pengembalian atau penolakan" name="catatan_validasi" required />
                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.button type="submit" name="decision" value="dikembalikan" size="sm" variant="secondary">Kembalikan ke Penjualan</x-ui.button>
                                        <x-ui.button type="submit" name="decision" value="ditolak" size="sm" variant="danger">Tolak kebutuhan</x-ui.button>
                                    </div>
                                </form>
                            </details>
                        </div>
                        @endif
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
                    @include('produksi.route_fields',['custom'=>true])
                    <x-ui.input label="Catatan / Instruksi Kerja (Opsional)" name="instruksi_kerja" />
                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'modal-terbit-spk-{{ $req->id }}')">Batal</x-ui.button>
                    <x-ui.button type="submit" name="aksi" value="draf" variant="secondary">Simpan draf</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Terbitkan SPK</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endif
    @endforeach
</x-layouts.app>
