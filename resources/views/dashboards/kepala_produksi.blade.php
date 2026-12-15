<x-layouts.app
    title="Ringkasan Produksi"
    pageTitle="Jadwal dan produksi"
    pageDescription="Periksa permintaan baru dan dahulukan pekerjaan dengan tenggat terdekat."
    :breadcrumbs="[['label' => 'Ringkasan Produksi']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('produksi.spk.index')" variant="primary" icon="clipboard-list">
            Kelola & Terbitkan SPK
        </x-ui.button>
    </x-slot:primaryAction>

    <x-ui.work-queue title="Perlu ditindaklanjuti" :items="[
        [$stats['spk_lewat_tenggat'], 'SPK melewati tenggat', route('produksi.spk.index')],
        [$stats['permintaan_custom'], 'Permintaan Custom perlu divalidasi', route('produksi.permintaan.index')],
        [$stats['rusak_permanen_menunggu'], 'Usulan rusak permanen perlu diputuskan', route('qc.rusak-permanen.index')],
    ]" />
    <div class="space-y-6">
        @if($permintaanCustom->isNotEmpty())
        <x-ui.card title="Validasi Kebutuhan Produksi Custom" subtitle="Pesanan Custom yang telah disahkan Penjualan." :padding="false">

<x-ui.table :headers="['No. Permintaan', 'Pelanggan', 'Target Qty', 'Target Selesai', 'Status']">
                    @foreach($permintaanCustom as $req)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#253047]"><a class="detail-link" href="{{ route('produksi.permintaan.index') }}">{{ $req->nomor_permintaan }}</a></td>
                            <td class="px-4 py-3">{{ $req->detailPenjualan?->penjualan?->pelanggan?->nama }}</td>
                            <td class="px-4 py-3">{{ number_format($req->jumlah_target) }} pcs</td>
                            <td class="px-4 py-3">{{ $req->target_selesai?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="yellow">Menunggu Validasi</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
        </x-ui.card>
        @endif

        <x-ui.card title="SPK aktif ({{ $stats['spk_aktif'] }})" subtitle="Pilih nomor SPK untuk mengatur operator, bahan, dan serah terima." :padding="false">
            @if($spkAktifList->isEmpty())
                <x-ui.empty-state
                    icon="clipboard-list"
                    title="Belum ada SPK aktif"
                    description="Terbitkan SPK Custom dari validasi penjualan atau SPK RESTOCK untuk kebutuhan stok."
                />
            @else
                <x-ui.table :headers="['Nomor SPK', 'Jenis', 'Produk', 'Target', 'Tenggat', 'Status']">
                    @foreach($spkAktifList as $spk)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#253047]">
                                <a href="{{ route('produksi.spk.show', $spk) }}" class="text-[#333E5B] hover:underline">{{ $spk->nomor_spk }}</a>
                            </td>
                            <td class="px-4 py-3">{{ strtoupper($spk->jenis_spk) }}</td>
                            <td class="px-4 py-3">{{ $spk->nama_produk_snapshot }}</td>
                            <td class="px-4 py-3">{{ number_format($spk->jumlah_target) }} pcs</td>
                            <td class="px-4 py-3">{{ $spk->tanggal_target_selesai?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$spk->status->badgeVariant()">{{ $spk->status->label() }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
