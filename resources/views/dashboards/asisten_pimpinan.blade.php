<x-layouts.app
    title="Ringkasan Keputusan Asisten Pimpinan"
    pageTitle="Ringkasan Keputusan & Persetujuan"
    pageDescription="Kelola persetujuan PR, penyesuaian stock opname, verifikasi pembayaran, dan daftar harga perusahaan."
    :breadcrumbs="[['label' => 'Ringkasan Keputusan']]"
>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat-card
            label="PR Menunggu Persetujuan"
            value="{{ number_format($stats['pr_menunggu']) }}"
            hint="Pengajuan pembelian dari Kepala Gudang"
            icon="clipboard-check"
            :tone="$stats['pr_menunggu'] > 0 ? 'warning' : 'default'"
        />
        <x-ui.stat-card
            label="Penyesuaian Stok Menunggu"
            value="{{ number_format($stats['opname_menunggu']) }}"
            hint="Hasil stock opname perlu keputusan"
            icon="scale"
            :tone="$stats['opname_menunggu'] > 0 ? 'warning' : 'default'"
        />
        <x-ui.stat-card
            label="Pembayaran Perlu Verifikasi"
            value="{{ number_format($stats['pembayaran_menunggu']) }}"
            hint="Bukti bayar tercatat Admin Penjualan"
            icon="badge-check"
            :tone="$stats['pembayaran_menunggu'] > 0 ? 'info' : 'default'"
        />
        <x-ui.stat-card
            label="Produk Katalog Aktif"
            value="{{ number_format($stats['produk_aktif']) }}"
            hint="Siap ditetapkan harga berlakunya"
            icon="tags"
        />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <a href="{{ route('gudang.pr.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 block transition-colors">
            <p class="text-sm font-bold text-[#253047]">Persetujuan PR</p>
            <p class="text-xs text-[#6B7280] mt-0.5">Setujui pengajuan pembelian bahan</p>
        </a>
        <a href="{{ route('gudang.opname.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 block transition-colors">
            <p class="text-sm font-bold text-[#253047]">Penyesuaian Stok</p>
            <p class="text-xs text-[#6B7280] mt-0.5">Setujui hasil stock opname Gudang</p>
        </a>
        <a href="{{ route('penjualan.harga.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 block transition-colors">
            <p class="text-sm font-bold text-[#253047]">Atur Harga & Tarif</p>
            <p class="text-xs text-[#6B7280] mt-0.5">Harga Ready Stock & tarif Custom</p>
        </a>
        <a href="{{ route('master.users.index') }}" class="bg-white rounded-xl border border-[#E5E7EB] hover:border-[#333E5B] p-4 block transition-colors">
            <p class="text-sm font-bold text-[#253047]">Kelola Akun Pegawai</p>
            <p class="text-xs text-[#6B7280] mt-0.5">Tambah atau nonaktifkan akun</p>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card title="Antrean Persetujuan PR" subtitle="Purchase Requisition menunggu keputusan sebagian atau penuh." :padding="false">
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
                            <td class="px-4 py-3 font-medium text-[#253047]">{{ $pr->nomor_pr }}</td>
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
                            <td class="px-4 py-3 font-medium text-[#253047]">{{ $opname->nomor_opname }}</td>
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

    <x-ui.card title="Bukti Pembayaran Menunggu Verifikasi" subtitle="Validasi bukti pembayaran yang dicatat oleh Admin Penjualan." :padding="false">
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
                        <td class="px-4 py-3">{{ $bayar->penjualan?->nomor_penjualan }}</td>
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
</x-layouts.app>
