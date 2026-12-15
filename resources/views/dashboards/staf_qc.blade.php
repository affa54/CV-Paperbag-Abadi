<x-layouts.app
    title="Antrean Pemeriksaan QC"
    pageTitle="Area Kerja Staf Quality Control"
    pageDescription="Periksa hasil produksi secara independen berdasarkan standar SPK, catat cacat, dan lakukan QC ulang."
    :breadcrumbs="[['label' => 'Antrean Pemeriksaan']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('qc.index')" variant="primary" icon="clipboard-check">
            Buka Antrean Pemeriksaan QC
        </x-ui.button>
    </x-slot:primaryAction>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat-card label="Menunggu Pemeriksaan" value="{{ number_format($stats['menunggu_qc']) }}" hint="Antrean masuk dari operator" icon="clock" :tone="$stats['menunggu_qc'] > 0 ? 'warning' : 'default'" />
        <x-ui.stat-card label="Sedang Diperiksa" value="{{ number_format($stats['sedang_diperiksa']) }}" hint="Pemeriksaan aktif" icon="search-check" tone="info" />
        <x-ui.stat-card label="Antrean QC Ulang" value="{{ number_format($stats['qc_ulang_menunggu']) }}" hint="Hasil perbaikan (rework)" icon="rotate-ccw" />
        <x-ui.stat-card label="Pengajuan Rusak Permanen" value="{{ number_format($stats['rusak_permanen_diajukan']) }}" hint="Menunggu keputusan Kepala Produksi" icon="x-octagon" />
    </div>

    <x-ui.card title="Antrean Pengajuan QC" subtitle="Diurutkan berdasarkan waktu pengajuan terawal agar pemeriksaan tepat waktu." :padding="false">
        @if($antreanQc->isEmpty())
            <x-ui.empty-state
                icon="clipboard-check"
                title="Antrean pemeriksaan QC kosong"
                description="Pengajuan QC hasil cetak, pelipatan, penalian, pra-packing, maupun QC ulang akan muncul di sini."
            />
        @else
            <x-ui.table :headers="['No. Pengajuan', 'Nomor SPK', 'Tahapan', 'Jenis', 'Diajukan / Sisa', 'Waktu Pengajuan', 'Status']">
                @foreach($antreanQc as $item)
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#253047]"><a class="underline" href="{{ route('qc.show',$item) }}">{{ $item->nomor_pengajuan_qc }}</a></td>
                        <td class="px-4 py-3">{{ $item->spkProduksi?->nomor_spk }}</td>
                        <td class="px-4 py-3">{{ $item->spkTahap?->nama_tahap_snapshot }}</td>
                        <td class="px-4 py-3">{{ $item->jenis_pengajuan === 'ulang' ? 'QC Ulang' : 'QC Awal' }}</td>
                        <td class="px-4 py-3 font-medium">{{ $item->qty_diajukan }} / {{ $item->qty_diajukan - $item->pemeriksaanQc->sum('qty_diperiksa') }} pcs</td>
                        <td class="px-4 py-3">{{ $item->waktu_pengajuan?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <x-ui.badge :variant="$item->status->badgeVariant()">{{ $item->status->label() }}</x-ui.badge>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layouts.app>
