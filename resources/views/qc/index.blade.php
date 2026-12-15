<x-layouts.app
    title="Antrean Pemeriksaan QC"
    pageTitle="Antrean Pemeriksaan Quality Control"
    pageDescription="Pengajuan yang belum selesai tampil lebih dahulu. Pilih nomor untuk memeriksa hasil dan riwayat."
    :breadcrumbs="[['label' => 'Antrean QC']]"
>
    <x-ui.card>
        <form method="GET" class="flex flex-wrap gap-3 items-end mb-4">
            <x-ui.input label="Nomor SPK" name="spk" :value="request('spk')" />
            <x-ui.input label="Tahap" name="tahap" :value="request('tahap')" />
            <x-ui.select label="Jenis" name="jenis" placeholder="Semua" :selected="request('jenis')" :options="['awal'=>'Awal','ulang'=>'Ulang']" />
            <x-ui.select label="Status" name="status" placeholder="Semua" :selected="request('status')" :options="['menunggu_qc'=>'Menunggu','sedang_diperiksa'=>'Sebagian','selesai'=>'Selesai']" />
            <x-ui.button type="submit">Terapkan</x-ui.button>
            <x-ui.button variant="secondary" :href="route('qc.index')">Reset</x-ui.button>
        </form>
        <x-ui.table :headers="['Pengajuan dan SPK', 'Tahap', 'Operator dan waktu', 'Diajukan', 'Diperiksa', 'Sisa', 'Status']">
            @forelse($antrean as $item)
                @php($checked = $item->pemeriksaanQc->sum('qty_diperiksa'))
                <tr>
                    <td class="p-3"><a href="{{ route('qc.show',$item) }}" class="font-semibold text-blue-800 underline">{{ $item->nomor_pengajuan_qc }}</a><br>{{ $item->spkProduksi->nomor_spk }}</td>
                    <td class="p-3">{{ $item->spkTahap->nama_tahap_snapshot }}<br>QC {{ $item->jenis_pengajuan }}</td>
                    <td class="p-3">{{ $item->pengaju->name }} · {{ $item->waktu_pengajuan->format('d/m/Y H:i') }}
                        @if(!$checked)<br>Menunggu {{ $item->waktu_pengajuan->diffForHumans(null, true) }}@endif
                    </td>
                    <td class="p-3">{{ $item->qty_diajukan }}</td><td class="p-3">{{ $checked }}</td>
                    <td class="p-3 font-semibold">{{ $item->qty_diajukan - $checked }} pcs</td>
                    <td class="p-3">{{ $item->status->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-4">Tidak ada pengajuan yang sesuai filter.</td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    <div>{{ $antrean->links() }}</div>
</x-layouts.app>
