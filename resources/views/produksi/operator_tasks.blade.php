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
                    <x-ui.badge variant="blue">{{ ucfirst($tugas->status) }}</x-ui.badge>
                </x-slot:actions>

                <div x-data="{ mode: 'progres' }" class="space-y-4">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" x-on:click="mode = 'progres'"
                            :class="mode === 'progres' ? 'bg-[#333E5B] text-white' : 'bg-[#F6F7FB] text-[#253047] border border-[#E5E7EB]'"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold">
                            1. Catat Progres Kerja
                        </button>
                        <button type="button" x-on:click="mode = 'qc'"
                            :class="mode === 'qc' ? 'bg-[#333E5B] text-white' : 'bg-[#F6F7FB] text-[#253047] border border-[#E5E7EB]'"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold">
                            2. Ajukan Pemeriksaan QC
                        </button>
                    </div>

                    <form x-show="mode === 'progres'" method="POST" action="{{ route('produksi.operator.progres', $tahap) }}" class="space-y-3 p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <x-ui.input label="Waktu Mulai" name="waktu_mulai" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                            <x-ui.input label="Waktu Selesai" name="waktu_selesai" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" />
                            <x-ui.input label="Jumlah Dikerjakan" name="qty_dikerjakan" type="number" suffix="pcs" required />
                            <x-ui.input label="Jumlah Selesai" name="qty_selesai" type="number" suffix="pcs" required />
                        </div>
                        <x-ui.input label="Hambatan / Catatan (Opsional)" name="hambatan" placeholder="Kosongkan jika lancar" />
                        <x-ui.button type="submit" size="sm" variant="primary" icon="save">Simpan Progres</x-ui.button>
                    </form>

                    <form x-show="mode === 'qc'" x-cloak method="POST" action="{{ route('produksi.operator.ajukan-qc', $tahap) }}" class="space-y-3 p-4 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB]">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-ui.input label="Jumlah Siap Diperiksa QC" name="qty_diajukan" type="number" suffix="pcs" required />
                            <x-ui.input label="Catatan Pengajuan (Opsional)" name="catatan" />
                        </div>
                        <x-ui.button type="submit" size="sm" variant="primary" icon="search-check">Kirim ke Antrean QC</x-ui.button>
                    </form>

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

        @if($reworkList->isNotEmpty())
            <x-ui.card title="Daftar Perbaikan (Rework)">
                <div class="space-y-4">
                    @foreach($reworkList as $rw)
                        <form method="POST" action="{{ route('produksi.operator.rework', $rw) }}" class="p-4 rounded-xl border border-amber-200 bg-amber-50/50 space-y-3">
                            @csrf
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold">{{ $rw->nomor_rework }} — {{ $rw->spkTahap?->spkProduksi?->nomor_spk }} ({{ $rw->spkTahap?->nama_tahap_snapshot }})</p>
                                <x-ui.badge variant="yellow">Perlu Perbaikan: {{ $rw->qty_gagal_awal }} pcs</x-ui.badge>
                            </div>
                            <p class="text-xs text-[#6B7280]">Instruksi QC: {{ $rw->instruksi_perbaikan }}</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                <x-ui.input label="Jumlah Diperbaiki" name="qty_diperbaiki" type="number" :value="$rw->qty_gagal_awal" suffix="pcs" required />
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
