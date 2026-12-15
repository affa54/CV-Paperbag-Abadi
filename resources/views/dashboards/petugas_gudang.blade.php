<x-layouts.app
    title="Antrean Operasional Gudang"
    pageTitle="Pekerjaan gudang"
    pageDescription="Pilih pekerjaan untuk mencatat jumlah fisik dan lokasi barang."
    :breadcrumbs="[['label' => 'Antrean Operasional']]"
>
    <x-ui.work-queue title="Perlu ditindaklanjuti" :items="[
        [$stats['permintaan_bahan'], 'Permintaan bahan dari Produksi', route('gudang.penyerahan-bahan.index')],
        [$stats['penyiapan_barang'], 'Pesanan perlu disiapkan atau diserahkan', route('gudang.penyiapan.index')],
        [$stats['serah_terima_produksi'], 'Hasil produksi untuk diterima', route('gudang.penerimaan-hasil.index')],
        [$stats['pengembalian_bahan'], 'Pengembalian bahan untuk diperiksa', route('gudang.pengembalian-bahan.index')],
        [$stats['po_terbuka'], 'Pesanan pemasok belum selesai', route('gudang.penerimaan-supplier.index')],
    ]" />
    <div class="space-y-5">
        <x-ui.card title="Penyiapan dan pengeluaran barang" subtitle="Instruksi penyiapan dari transaksi penjualan yang sudah disahkan." :padding="false">
            @if($antreanPenyiapan->isEmpty())
                <x-ui.empty-state
                    icon="scan-barcode"
                    title="Belum ada instruksi penyiapan barang"
                    description="Penjualan Ready Stock yang disahkan dan barang Custom yang sudah diterima gudang akan muncul di sini."
                />
            @else
                <x-ui.table :headers="['No. Penyiapan', 'No. Penjualan', 'Pelanggan', 'Status']">
                    @foreach($antreanPenyiapan as $siap)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#253047]"><a class="detail-link" href="{{ route('gudang.penyiapan.index') }}">{{ $siap->nomor_penyiapan }}</a></td>
                            <td class="px-4 py-3">{{ $siap->penjualan?->nomor_penjualan }}</td>
                            <td class="px-4 py-3">{{ $siap->penjualan?->pelanggan?->nama }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="blue">{{ ucfirst(str_replace('_', ' ', $siap->status)) }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>

        <x-ui.card title="Antrean Permintaan Bahan Produksi" subtitle="Pengajuan bahan berdasarkan SPK dan BOM dari Kepala Produksi." :padding="false">
            @if($antreanPermintaanBahan->isEmpty())
                <x-ui.empty-state
                    icon="package-minus"
                    title="Tidak ada permintaan bahan terbuka"
                    description="Permintaan bahan baku dari SPK aktif akan tampil di sini untuk diserahkan oleh petugas."
                />
            @else
                <x-ui.table :headers="['No. Permintaan', 'Nomor SPK', 'Tgl Dibutuhkan', 'Status']">
                    @foreach($antreanPermintaanBahan as $minta)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#253047]"><a class="detail-link" href="{{ route('gudang.penyerahan-bahan.index') }}">{{ $minta->nomor_permintaan }}</a></td>
                            <td class="px-4 py-3">{{ $minta->spkProduksi?->nomor_spk }}</td>
                            <td class="px-4 py-3">{{ $minta->tanggal_dibutuhkan?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="yellow">{{ ucfirst(str_replace('_', ' ', $minta->status)) }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
