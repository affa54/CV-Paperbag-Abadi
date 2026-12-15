<x-layouts.app
    title="Antrean Pemeriksaan QC"
    pageTitle="Antrean Pemeriksaan Quality Control"
    pageDescription="Pilih kartu pengajuan QC di bawah untuk mencatat jumlah lolos dan jumlah gagal."
    :breadcrumbs="[['label' => 'Antrean QC']]"
>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($antrean as $item)
            <x-ui.card>
                <div class="flex items-start justify-between gap-2 mb-2">
                    <span class="text-xs font-bold text-[#333E5B]">{{ $item->nomor_pengajuan_qc }}</span>
                    <x-ui.badge :variant="$item->status->badgeVariant()">{{ $item->status->label() }}</x-ui.badge>
                </div>

                <h3 class="text-base font-bold text-[#253047]">{{ $item->spkProduksi?->nomor_spk }}</h3>
                <p class="text-xs font-medium text-[#333E5B] mt-0.5">{{ $item->spkTahap?->nama_tahap_snapshot }}</p>
                <p class="text-xs text-[#6B7280] mt-1">
                    Diajukan oleh {{ $item->pengaju?->name }} • {{ $item->waktu_pengajuan?->format('d/m/Y H:i') }}
                </p>

                <div class="mt-4 p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] flex items-center justify-between text-xs">
                    <span class="text-[#6B7280]">{{ $item->jenis_pengajuan === 'ulang' ? 'QC Ulang (Rework)' : 'Pemeriksaan Awal' }}</span>
                    <span class="text-base font-bold text-[#253047]">{{ number_format($item->qty_diajukan) }} pcs</span>
                </div>

                <div class="mt-4">
                    <x-ui.button :href="route('qc.show', $item)" size="sm" :variant="$item->status === \App\Enums\StatusQc::SELESAI ? 'secondary' : 'primary'" class="w-full">
                        {{ $item->status === \App\Enums\StatusQc::SELESAI ? 'Lihat Hasil Pemeriksaan' : 'Mulai Periksa Sekarang →' }}
                    </x-ui.button>
                </div>
            </x-ui.card>
        @empty
            <div class="md:col-span-3">
                <x-ui.card><x-ui.empty-state icon="clipboard-check" title="Antrean pemeriksaan QC kosong" /></x-ui.card>
            </div>
        @endforelse
    </div>

    <div>{{ $antrean->links() }}</div>
</x-layouts.app>
