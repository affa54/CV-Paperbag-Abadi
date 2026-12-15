<x-layouts.app
    title="Ringkasan Keputusan Asisten Pimpinan"
    pageTitle="Persetujuan dan pembayaran"
    pageDescription="Buka dokumen untuk memeriksa bukti dan mencatat keputusan."
    :breadcrumbs="[['label' => 'Ringkasan Keputusan']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('penjualan.harga.index')">Catat usulan harga</x-ui.button>
    </x-slot:primaryAction>
    <x-ui.work-queue title="Perlu ditindaklanjuti" :items="[
        [$stats['pembayaran_menunggu'], 'Pembayaran perlu diverifikasi', '#pembayaran'],
        [$stats['pr_menunggu'], 'Permintaan pembelian menunggu keputusan', route('gudang.pr.index')],
        [$stats['opname_menunggu'], 'Penyesuaian stok menunggu keputusan', route('gudang.opname.index')],
    ]" />
    <div class="space-y-5">
        <x-ui.card title="Permintaan pembelian" subtitle="Periksa jumlah yang diajukan setiap bahan." :padding="false">
            @if($prMenunggu->isEmpty())
                <x-ui.empty-state
                    icon="clipboard-check"
                    title="Belum ada PR menunggu persetujuan"
                    description="Pengajuan Purchase Requisition dari Kepala Gudang akan tampil di sini."
                />
            @else
                <x-ui.table :headers="['Nomor PR', 'Tanggal Butuh', 'Pembuat', 'Status']">
                    @foreach($prMenunggu as $pr)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#253047]"><a class="detail-link" href="{{ route('gudang.pr.show', $pr) }}">{{ $pr->nomor_pr }}</a></td>
                            <td class="px-4 py-3">{{ $pr->tanggal_dibutuhkan?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">{{ $pr->pembuat?->name }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="yellow">{{ $pr->status->label() }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>

        <x-ui.card title="Pengajuan Penyesuaian Stock Opname" subtitle="Selisih stok fisik yang diajukan Kepala Gudang." :padding="false">
            @if($opnameMenunggu->isEmpty())
                <x-ui.empty-state
                    icon="scale"
                    title="Tidak ada pengajuan stock opname"
                    description="Pengajuan penyesuaian stok akan tampil di sini untuk persetujuan Anda."
                />
            @else
                <x-ui.table :headers="['Nomor Opname', 'Tanggal', 'Lokasi', 'Status']">
                    @foreach($opnameMenunggu as $opname)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#253047]"><a class="detail-link" href="{{ route('gudang.opname.index') }}">{{ $opname->nomor_opname }}</a></td>
                            <td class="px-4 py-3">{{ $opname->tanggal_opname?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">{{ $opname->lokasiPenyimpanan?->nama ?? 'Semua Lokasi' }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="yellow">{{ $opname->status->label() }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>

    <x-ui.card id="pembayaran" title="Bukti Pembayaran Menunggu Verifikasi" subtitle="Validasi bukti pembayaran yang dicatat oleh Admin Penjualan." :padding="false">
        @if($pembayaranMenunggu->isEmpty())
            <x-ui.empty-state
                icon="wallet"
                title="Belum ada bukti pembayaran menunggu verifikasi"
                description="Pembayaran baru dari transaksi penjualan akan muncul di daftar ini."
            />
        @else
            <x-ui.table :headers="['Nomor Bayar', 'Nomor Penjualan', 'Pelanggan', 'Nominal', 'Status']">
                @foreach($pembayaranMenunggu as $bayar)
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#253047]">{{ $bayar->nomor_pembayaran }}</td>
                        <td class="px-4 py-3"><a class="detail-link" href="{{ route('penjualan.show', $bayar->penjualan) }}">{{ $bayar->penjualan?->nomor_penjualan }}</a></td>
                        <td class="px-4 py-3">{{ $bayar->penjualan?->pelanggan?->nama }}</td>
                        <td class="px-4 py-3 font-medium">Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <x-ui.badge variant="yellow">Menunggu Verifikasi</x-ui.badge>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    <a class="detail-link text-sm" href="{{ route('master.produk.index') }}">Lihat katalog · {{ $stats['produk_aktif'] }} produk aktif</a>
</x-layouts.app>
