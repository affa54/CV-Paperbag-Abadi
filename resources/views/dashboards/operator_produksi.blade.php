<x-layouts.app
    title="Pekerjaan Saya"
    pageTitle="Pekerjaan Saya"
    pageDescription="Daftar tahapan produksi dan perbaikan (rework) yang ditugaskan kepada Anda hari ini."
    :breadcrumbs="[['label' => 'Pekerjaan Saya']]"
>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-ui.stat-card label="Tugas Tahapan Aktif" value="{{ number_format($stats['tugas_aktif']) }}" hint="Penugasan dari Kepala Produksi" icon="play-circle" tone="info" />
        <x-ui.stat-card label="Tugas Perbaikan (Rework)" value="{{ number_format($stats['rework_aktif']) }}" hint="Hasil gagal QC perlu diperbaiki" icon="wrench" :tone="$stats['rework_aktif'] > 0 ? 'warning' : 'default'" />
        <x-ui.stat-card label="Menunggu Pemeriksaan QC" value="{{ number_format($stats['qc_menunggu']) }}" hint="Pengajuan QC Anda" icon="search-check" />
    </div>

    {{-- Mobile-friendly cards for Operator Produksi --}}
    <x-ui.card title="Daftar Penugasan Tahap Produksi" subtitle="Catat progres pekerjaan dan ajukan pemeriksaan QC setelah tahap selesai.">
        @if($pekerjaanSaya->isEmpty())
            <x-ui.empty-state
                icon="clipboard-list"
                title="Belum ada penugasan aktif"
                description="Penugasan tahapan SPK dari Kepala Produksi akan tampil di sini beserta instruksi kerja dan target jumlah."
            />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($pekerjaanSaya as $tugas)
                    <div class="rounded-xl border border-[#E5E7EB] p-4 bg-[#F6F7FB] space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-bold text-[#253047]">{{ $tugas->spkTahap?->spkProduksi?->nomor_spk }}</span>
                            <x-ui.badge variant="blue">{{ ucfirst($tugas->status) }}</x-ui.badge>
                        </div>
                        <p class="text-sm font-medium text-[#333E5B]">{{ $tugas->spkTahap?->nama_tahap_snapshot }}</p>
                        <p class="text-xs text-[#6B7280]">
                            Target: {{ number_format($tugas->spkTahap?->target_qty ?? 0) }} pcs •
                            Lolos QC: {{ number_format($tugas->spkTahap?->qty_lolos_qc ?? 0) }} pcs
                        </p>
                        @if($tugas->catatan_tugas)
                            <p class="text-xs text-[#6B7280] bg-white rounded-lg p-2.5 border border-[#E5E7EB]">
                                {{ $tugas->catatan_tugas }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    <x-ui.card title="Daftar Perbaikan (Rework)" subtitle="Barang gagal QC yang membutuhkan perbaikan sebelum diajukan QC ulang.">
        @if($reworkSaya->isEmpty())
            <x-ui.empty-state
                icon="wrench"
                title="Tidak ada tugas perbaikan"
                description="Instruksi perbaikan dari hasil gagal QC akan muncul di daftar ini."
            />
        @else
            <div class="space-y-3">
                @foreach($reworkSaya as $rework)
                    <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-[#253047]">{{ $rework->nomor_rework }} — {{ $rework->spkTahap?->spkProduksi?->nomor_spk }}</p>
                            <p class="text-xs text-[#6B7280] mt-0.5">
                                Tahap: {{ $rework->spkTahap?->nama_tahap_snapshot }} • Jumlah gagal awal: {{ number_format($rework->qty_gagal_awal) }} pcs
                            </p>
                        </div>
                        <x-ui.badge variant="yellow">{{ ucfirst(str_replace('_', ' ', $rework->status)) }}</x-ui.badge>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>
</x-layouts.app>
