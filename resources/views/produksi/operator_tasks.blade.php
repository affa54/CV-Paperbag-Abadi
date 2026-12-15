<x-layouts.app
    title="Pekerjaan Saya"
    pageTitle="Pekerjaan Saya — Operator Produksi"
    pageDescription="Pilih tab tindakan di setiap kartu pekerjaan: catat progres atau ajukan pemeriksaan QC."
    :breadcrumbs="[['label' => 'Pekerjaan Saya']]"
>
    <div class="space-y-6">
        @forelse($penugasan as $tugas)
            @php $tahap = $tugas->spkTahap; $spk = $tahap?->spkProduksi; @endphp
            <x-ui.card
                title="{{ $spk?->nomor_spk }} — {{ $tahap?->nama_tahap_snapshot }}"
                subtitle="Produk: {{ $spk?->nama_produk_snapshot }} • Target: {{ number_format($tahap?->target_qty ?? 0) }} pcs • Lolos QC: {{ number_format($tahap?->qty_lolos_qc ?? 0) }} pcs"
            >
                <x-slot:actions>
                    @if($spk)
                        <x-ui.button :href="route('produksi.spk.show', $spk)" size="sm" variant="secondary">Detail SPK</x-ui.button>
                    @endif
                    <x-ui.badge variant="blue">{{ ucfirst($tugas->status) }}</x-ui.badge>
                </x-slot:actions>

    <x-ui.acuan :spk="$spk" />
                @php
                    $siap = $tahap->siapQc(auth()->user());
                    $sisa = $tahap->sisaPekerjaan();
                    $progress = $tahap->progresProduksi->first();
                @endphp
                <div class="mb-4 text-sm space-y-1">
                    <p>Progres saya {{ $tahap->progresProduksi->sum('qty_selesai') }} pcs · Sisa tahap {{ $sisa }} pcs · Siap QC {{ $siap }} pcs</p>
                    <p>Bahan diterima untuk {{ $spk->kapasitasBahan() }} tas. Batas tahap saat ini {{ $tahap->batasPekerjaan() }} tas.</p>
                    @if(!$spk->kapasitasBahan())<p>Minta Kepala Produksi memeriksa daftar kebutuhan dan penyerahan bahan dari Gudang.</p>@endif
                    @if($progress)<p>Terakhir dicatat {{ $progress->updated_at->format('d/m/Y H:i') }} · {{ $progress->hambatan }}</p>@endif
                    <p>{{ $tahap->standar_qc_snapshot }}</p>
                    @foreach($tahap->pengajuanQc->where('diajukan_oleh',auth()->id()) as $qc)
                        <p>{{ $qc->nomor_pengajuan_qc }} · {{ $qc->batchProduksi?->kode_batch }} · {{ $qc->status->label() }} · Lolos {{ $qc->pemeriksaanQc->sum('qty_lolos') }} · Gagal {{ $qc->pemeriksaanQc->sum('qty_gagal') }}</p>
                    @endforeach
                    @if(!$sisa)<p>Belum ada sisa yang dapat dikerjakan. Periksa progres dan QC tahap sebelumnya.</p>@endif
                    @if(!$tahap->wajib_qc)<p>Tahap ini tidak memerlukan QC.</p>@elseif(!$siap)<p>Catat hasil pekerjaan baru untuk mengajukan QC.</p>@endif
                </div>
                <div x-data="{ mode: 'progres' }" class="space-y-4">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" x-on:click="mode = 'progres'"
                            :class="mode === 'progres' ? 'bg-[#333E5B] text-white' : 'bg-[#F6F7FB] text-[#253047] border border-[#E5E7EB]'"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold">
                            1. Catat Progres Kerja
                        </button>
                        @if($tahap->wajib_qc && $siap)
                        <button type="button" x-on:click="mode = 'qc'"
                            :class="mode === 'qc' ? 'bg-[#333E5B] text-white' : 'bg-[#F6F7FB] text-[#253047] border border-[#E5E7EB]'"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold">
                            2. Ajukan Pemeriksaan QC
                        </button>
                        @endif
                    </div>

                    <form x-show="mode === 'progres'" method="POST" action="{{ route('produksi.operator.progres', $tahap) }}" class="space-y-3 p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <x-ui.input label="Waktu Mulai" name="waktu_mulai" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                            <x-ui.input label="Waktu Selesai" name="waktu_selesai" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" />
                            <x-ui.input label="Total dikerjakan" name="qty_dikerjakan" type="number" min="1" :value="$progress?->qty_dikerjakan" :max="$sisa + ($progress?->qty_selesai ?? 0)" suffix="pcs" required />
                            <x-ui.input label="Total selesai" name="qty_selesai" type="number" :value="$progress?->qty_selesai" min="0" suffix="pcs" required />
                        </div>
                        <x-ui.input label="Hambatan / Catatan (Opsional)" name="hambatan" placeholder="Kosongkan jika lancar" />
                        <x-ui.button type="submit" :disabled="!$sisa" size="sm" variant="primary" icon="save">Simpan Progres</x-ui.button>
                    </form>

                    @if($tahap->wajib_qc && $siap)
                    <form x-show="mode === 'qc'" x-cloak method="POST" action="{{ route('produksi.operator.ajukan-qc', $tahap) }}" class="space-y-3 p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-ui.input label="Jumlah Siap Diperiksa QC" name="qty_diajukan" type="number" min="1" :max="$siap" suffix="pcs" required />
                            <x-ui.input label="Catatan Pengajuan (Opsional)" name="catatan" />
                        </div>
                        <x-ui.button type="submit" size="sm" variant="primary" icon="search-check">Kirim ke Antrean QC</x-ui.button>
                    </form>
                    @endif

                    @if($tahap?->titik_qc_kode === 'qc_pra_packing' && $tahap->qty_lolos_qc > 0)
                        <form method="POST" action="{{ route('produksi.spk.serah-terima', $spk) }}" class="p-4 rounded-xl bg-green-50 border border-green-200 flex flex-wrap items-center justify-between gap-3">
                            @csrf
                            <div class="text-xs text-green-900">
                                <p class="font-semibold">Tahap Akhir Lolos QC Pra-Packing</p>
                                <p>Klik tombol untuk menyerahkan hasil baik ke Gudang.</p>
                            </div>
                            <x-ui.button type="submit" size="sm" variant="primary" icon="package-check">Ajukan Serah Terima ke Gudang</x-ui.button>
                        </form>
                    @endif
                </div>
            </x-ui.card>
        @empty
            <x-ui.card>
                <x-ui.empty-state icon="clipboard-list" title="Belum ada penugasan tahapan produksi" description="Penugasan tahapan dari Kepala Produksi akan tampil di sini." />
            </x-ui.card>
        @endforelse

        @foreach($penugasan->pluck('spkTahap.spkProduksi')->unique('id') as $order)
            @php
                $issued = $order->permintaanBahan->flatMap->penyerahanBahan->flatMap->detailPenyerahan;
            @endphp
            @if($issued->isNotEmpty())
                <details class="rounded-xl bg-white p-4 border border-line">
                    <summary class="font-semibold text-sm">Kembalikan sisa bahan · {{ $order->nomor_spk }}</summary>
                    <form method="POST" action="{{ route('produksi.spk.pengembalian-bahan',$order) }}" class="grid sm:grid-cols-2 gap-4 mt-3">
                        @csrf
                        @foreach($issued as $line)
                            @php $left = max(0,$line->qty_diserahkan - $line->pengembalian->sum('qty_diajukan')); @endphp
                            <div>
                                <input type="hidden" name="items[{{ $line->id }}][detail_penyerahan_bahan_id]" value="{{ $line->id }}">
                                <x-ui.input label="{{ $line->penyerahanBahan->nomor_penyerahan }} · {{ $line->persediaan->itemPersediaan->bahanBaku->nama }} · Maks. {{ $left }}" name="items[{{ $line->id }}][qty_diajukan]" type="number" min="0" :max="$left" value="0" step="0.0001" />
                            </div>
                        @endforeach
                        <x-ui.input label="Catatan pengembalian" name="catatan" />
                        <x-ui.button type="submit">Ajukan pengembalian</x-ui.button>
                    </form>
                </details>
            @endif
        @endforeach

        @if($reworkList->isNotEmpty())
            <x-ui.card title="Daftar Perbaikan (Rework)">
                <div class="space-y-4">
                    @foreach($reworkList as $rw)
                        <form method="POST" action="{{ route('produksi.operator.rework', $rw) }}" class="p-4 rounded-xl border border-amber-200 bg-amber-50/50 space-y-3">
                            @csrf
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold">{{ $rw->nomor_rework }} — {{ $rw->spkTahap?->spkProduksi?->nomor_spk }} ({{ $rw->spkTahap?->nama_tahap_snapshot }})</p>
                                <x-ui.badge variant="yellow">Perlu Perbaikan: {{ $rw->sisaPerbaikan() }} pcs</x-ui.badge>
                            </div>
                            <p class="text-xs text-[#6B7280]">Instruksi QC: {{ $rw->instruksi_perbaikan }}</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                <x-ui.input label="Jumlah Diperbaiki" name="qty_diperbaiki" type="number" :value="$rw->sisaPerbaikan()" :max="$rw->sisaPerbaikan()" suffix="pcs" required />
                                <x-ui.input label="Tindakan Perbaikan" name="tindakan_perbaikan" required />
                                <x-ui.button type="submit" size="md" variant="primary" icon="rotate-ccw">Selesai & Ajukan QC Ulang</x-ui.button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
