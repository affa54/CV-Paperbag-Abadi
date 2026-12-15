<x-layouts.app
    title="Antrean Operasional Gudang"
    pageTitle="Area Kerja Petugas Gudang"
    pageDescription="Eksekusi picking, packing, pengeluaran barang & surat jalan, penyerahan bahan produksi, dan inbound QC."
    :breadcrumbs="[['label' => 'Antrean Operasional']]"
>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <x-ui.stat-card label="Permintaan Bahan Produksi" value="{{ number_format($stats['permintaan_bahan']) }}" hint="Menunggu penyerahan bahan" icon="package-minus" :tone="$stats['permintaan_bahan'] > 0 ? 'warning' : 'default'" />
        <x-ui.stat-card label="Pengembalian Bahan" value="{{ number_format($stats['pengembalian_bahan']) }}" hint="Perlu cek kondisi fisik" icon="package-plus" />
        <x-ui.stat-card label="Serah Terima Produksi" value="{{ number_format($stats['serah_terima_produksi']) }}" hint="Barang jadi lolos QC" icon="package-check" tone="info" />
        <x-ui.stat-card label="Antrean Picking & Packing" value="{{ number_format($stats['penyiapan_barang']) }}" hint="Penjualan teralokasi" icon="scan-barcode" />
        <x-ui.stat-card label="PO Menunggu Datang" value="{{ number_format($stats['po_terbuka']) }}" hint="Siap inbound QC" icon="clipboard-check" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <a href="{{ route('gudang.penyiapan.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 block transition-colors">
            <p class="text-sm font-bold text-[#253047]">1. Picking & Surat Jalan</p>
            <p class="text-xs text-[#6B7280] mt-0.5">Kemas & keluarkan barang pesanan</p>
        </a>
        <a href="{{ route('gudang.penyerahan-bahan.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 block transition-colors">
            <p class="text-sm font-bold text-[#253047]">2. Serahkan Bahan Produksi</p>
            <p class="text-xs text-[#6B7280] mt-0.5">Penuhi permintaan bahan SPK</p>
        </a>
        <a href="{{ route('gudang.penerimaan-hasil.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 block transition-colors">
            <p class="text-sm font-bold text-[#253047]">3. Terima Hasil Produksi</p>
            <p class="text-xs text-[#6B7280] mt-0.5">Masukkan produk lolos QC ke rak</p>
        </a>
        <a href="{{ route('gudang.penerimaan-supplier.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 block transition-colors">
            <p class="text-sm font-bold text-[#253047]">4. Terima Supplier (PO)</p>
            <p class="text-xs text-[#6B7280] mt-0.5">Cek barang masuk & karantina</p>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card title="Antrean Picking, Packing & Dispatch" subtitle="Instruksi penyiapan dari transaksi penjualan yang sudah disahkan." :padding="false">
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
                            <td class="px-4 py-3 font-medium text-[#253047]">{{ $siap->nomor_penyiapan }}</td>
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
                            <td class="px-4 py-3 font-medium text-[#253047]">{{ $minta->nomor_permintaan }}</td>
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
