<x-layouts.app
    title="Antrean Pemeriksaan QC"
    pageTitle="Pemeriksaan mutu"
    pageDescription="Mulai dari pengajuan terlama. Pemeriksaan sebagian tetap ada di antrean."
    :breadcrumbs="[['label' => 'Antrean Pemeriksaan']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('qc.index')" variant="primary" icon="clipboard-check">
            Buka Antrean Pemeriksaan QC
        </x-ui.button>
    </x-slot:primaryAction>

    <x-ui.card title="Urutan pemeriksaan" :padding="false">
        @if($antreanQc->isEmpty())
            <x-ui.empty-state
                icon="clipboard-check"
                title="Antrean pemeriksaan QC kosong"
                description="Pengajuan QC hasil cetak, pelipatan, penalian, pra-packing, maupun QC ulang akan muncul di sini."
            />
        @else
            <ul class="divide-y divide-line">
                @foreach($antreanQc as $item)
                    <li>
                        <a class="work-link flex-wrap" href="{{ route('qc.show', $item) }}">
                            <span class="flex-1 min-w-40">
                                <strong>{{ $item->spkTahap->nama_tahap_snapshot }} · {{ $item->jenis_pengajuan === 'ulang' ? 'QC ulang' : 'QC awal' }}</strong>
                                <small>{{ $item->spkProduksi->nomor_spk }} · {{ $item->nomor_pengajuan_qc }}</small>
                                <small>{{ $item->pengaju?->name }} · {{ $item->waktu_pengajuan->format('d/m/Y H:i') }}</small>
                            </span>
                            <span>
                                <strong>Sisa {{ $item->qty_diajukan - $item->pemeriksaanQc->sum('qty_diperiksa') }} pcs</strong>
                                <small>Dari {{ $item->qty_diajukan }} pcs · {{ $item->status->label() }}</small>
                            </span>
                            <i data-lucide="chevron-right" class="size-4"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
    <details class="text-sm">
        <summary class="font-semibold">Rincian antrean dan tindak lanjut</summary>
        <p class="my-3">Menunggu {{ $stats['menunggu_qc'] }} pengajuan, termasuk {{ $stats['qc_ulang_menunggu'] }} QC ulang. Sedang diperiksa {{ $stats['sedang_diperiksa'] }} pengajuan.</p>
        <a class="detail-link" href="{{ route('qc.rusak-permanen.index') }}">{{ $stats['rusak_permanen_diajukan'] }} usulan rusak permanen menunggu keputusan</a>
    </details>
</x-layouts.app>
