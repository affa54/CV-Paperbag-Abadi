<x-layouts.app
    title="Antrean Pemeriksaan QC"
    pageTitle="Antrean pemeriksaan mutu"
    pageDescription="Pengajuan yang belum selesai tampil lebih dahulu. Pilih nomor untuk memeriksa hasil dan riwayat."
    :breadcrumbs="[['label' => 'Antrean QC']]"
>
    @php
        $diperiksa = (int) ($qcSummary['total_diperiksa'] ?? 0);
        $lolos = (int) ($qcSummary['total_lolos'] ?? 0);
        $gagal = (int) ($qcSummary['total_gagal'] ?? 0);
        $passRate = $diperiksa > 0 ? number_format(($lolos / $diperiksa) * 100, 1, ',', '.') : '0,0';
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-ui.card>
            <p class="text-xs font-medium text-[#6B7280]">Menunggu QC</p>
            <p class="text-2xl font-bold text-[#253047] mt-1">{{ number_format($qcSummary['menunggu'] ?? 0) }}</p>
            <p class="text-xs text-[#6B7280] mt-1">Antrean baru dari operator</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs font-medium text-[#6B7280]">Diperiksa Sebagian</p>
            <p class="text-2xl font-bold text-[#333E5B] mt-1">{{ number_format($qcSummary['sebagian'] ?? 0) }}</p>
            <p class="text-xs text-[#6B7280] mt-1">Sisa pengajuan masih di antrean</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs font-medium text-[#6B7280]">Selesai Diperiksa</p>
            <p class="text-2xl font-bold text-[#16A34A] mt-1">{{ number_format($qcSummary['selesai'] ?? 0) }}</p>
            <p class="text-xs text-[#6B7280] mt-1">Total riwayat antrean tuntas</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs font-medium text-[#6B7280]">Tingkat Lolos QC</p>
            <p class="text-2xl font-bold text-[#253047] mt-1">{{ $passRate }}%</p>
            <p class="text-xs text-[#6B7280] mt-1">{{ number_format($lolos) }} lolos · {{ number_format($gagal) }} gagal</p>
        </x-ui.card>
    </div>

    <x-ui.card>
        <form method="GET" class="flex flex-wrap gap-3 items-end mb-4">
            <x-ui.input label="Nomor SPK" name="spk" :value="request('spk')" />
            <x-ui.input label="Tahap" name="tahap" :value="request('tahap')" />
            <x-ui.select label="Jenis" name="jenis" placeholder="Semua" :selected="request('jenis')" :options="['awal'=>'Awal','ulang'=>'Ulang']" />
            <x-ui.select label="Status" name="status" placeholder="Semua" :selected="request('status')" :options="['menunggu_qc'=>'Menunggu','sedang_diperiksa'=>'Sebagian','selesai'=>'Selesai']" />
            <x-ui.button type="submit">Terapkan</x-ui.button>
            <x-ui.button variant="secondary" :href="route('qc.index')">Reset</x-ui.button>
        </form>
        <div class="grid gap-3 sm:hidden">
            @forelse($antrean as $item)
                @php($checked = $item->pemeriksaanQc->sum('qty_diperiksa'))
                <a href="{{ route('qc.show',$item) }}" class="block rounded-xl border border-[#E5E7EB] bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div><p class="font-semibold text-[#253047]">{{ $item->spkTahap->nama_tahap_snapshot }}</p><p class="mt-1 text-xs text-slate-600">{{ ucfirst($item->jenis_pengajuan) }} · {{ $item->spkProduksi->nama_produk_snapshot }}</p></div>
                        <x-ui.badge :variant="$item->status->badgeVariant()">{{ $item->status->label() }}</x-ui.badge>
                    </div>
                    <p class="mt-3 text-sm font-semibold">Sisa {{ $item->qty_diajukan - $checked }} pcs dari {{ $item->qty_diajukan }}</p>
                    <p class="mt-1 text-xs text-slate-600">{{ $item->pengaju->name }} · {{ $item->waktu_pengajuan->format('d/m/Y H:i') }}</p>
                    <details class="mt-2 text-xs text-slate-500" x-on:click.stop><summary class="w-fit cursor-pointer">Nomor dokumen</summary><p class="mt-1">{{ $item->nomor_pengajuan_qc }} · SPK {{ $item->spkProduksi->nomor_spk }}</p></details>
                </a>
            @empty
                <x-ui.empty-state icon="check-circle" title="Antrean QC kosong" description="Pengajuan yang sesuai filter akan muncul di sini." />
            @endforelse
        </div>
        <div class="hidden sm:block">
        <x-ui.table :headers="['Tahap dan pengajuan', 'Operator dan waktu', 'Progres pemeriksaan', 'Status']">
            @forelse($antrean as $item)
                @php($checked = $item->pemeriksaanQc->sum('qty_diperiksa'))
                <tr>
                    <td class="p-3"><a class="detail-link" href="{{ route('qc.show',$item) }}">{{ $item->spkTahap->nama_tahap_snapshot }} · QC {{ $item->jenis_pengajuan }}</a>
                        <p class="mt-1 text-xs">{{ $item->nomor_pengajuan_qc }} · {{ $item->spkProduksi->nomor_spk }}</p>
                    </td>
                    <td class="p-3">{{ $item->pengaju->name }} · {{ $item->waktu_pengajuan->format('d/m/Y H:i') }}
                        @if(!$checked)<br>Menunggu {{ $item->waktu_pengajuan->diffForHumans(null, true) }}@endif
                    </td>
                    <td class="p-3">
                        <strong>Sisa {{ $item->qty_diajukan - $checked }} pcs</strong>
                        <p class="text-xs my-1">{{ $checked }} dari {{ $item->qty_diajukan }} pcs diperiksa</p>
                        <progress class="quantity-track" aria-label="Jumlah diperiksa" max="{{ $item->qty_diajukan }}" value="{{ $checked }}"></progress>
                    </td>
                    <td class="p-3">{{ $item->status->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="p-4">Tidak ada pengajuan yang sesuai filter.</td></tr>
            @endforelse
        </x-ui.table>
        </div>
    </x-ui.card>

    <div>{{ $antrean->links() }}</div>
</x-layouts.app>
