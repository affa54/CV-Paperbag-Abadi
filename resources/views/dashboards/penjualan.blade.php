<x-layouts.app
    title="Ringkasan Penjualan"
    pageTitle="Area Kerja Admin Penjualan"
    pageDescription="Layani pesanan Ready Stock dan Custom pelanggan, pantau persetujuan, pembayaran, serta pengiriman."
    :breadcrumbs="[['label' => 'Ringkasan Penjualan']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('penjualan.ready-stock.create')" variant="secondary" icon="receipt">
            Buat Penjualan Ready Stock
        </x-ui.button>
        <x-ui.button :href="route('penjualan.custom.create')" variant="primary" icon="sparkles">
            Buat Penjualan Custom
        </x-ui.button>
    </x-slot:primaryAction>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <x-ui.stat-card label="Transaksi Draf" value="{{ number_format($stats['draf']) }}" hint="Belum mengubah stok" icon="file-edit" />
        <x-ui.stat-card label="Menunggu Pelanggan" value="{{ number_format($stats['menunggu_persetujuan']) }}" hint="Desain / penawaran" icon="clock" tone="warning" />
        <x-ui.stat-card label="Sedang Diproses" value="{{ number_format($stats['dalam_proses']) }}" hint="Gudang / Produksi" icon="loader" tone="info" />
        <x-ui.stat-card label="Dalam Pengiriman" value="{{ number_format($stats['siap_atau_dikirim']) }}" hint="Perlu bukti terima" icon="truck" />
        <x-ui.stat-card label="Pelanggan Terdaftar" value="{{ number_format($stats['total_pelanggan']) }}" hint="Pelanggan aktif" icon="users" />
    </div>

    <x-ui.card title="Daftar Transaksi Penjualan Terbaru" subtitle="Pantau perkembangan pesanan dari draf hingga diterima pelanggan." :padding="false">
        @if($transaksiTerbaru->isEmpty())
            <x-ui.empty-state
                icon="shopping-bag"
                title="Belum ada transaksi penjualan"
                description="Transaksi Ready Stock dan Custom yang dibuat melalui WhatsApp atau datang langsung akan tampil di sini."
            />
        @else
            <x-ui.table :headers="['Nomor Penjualan', 'Pelanggan', 'Jenis', 'Tanggal', 'Total', 'Status']">
                @foreach($transaksiTerbaru as $trx)
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#253047]">
                            <a href="{{ route('penjualan.show', $trx) }}" class="text-[#333E5B] hover:underline">{{ $trx->nomor_penjualan }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $trx->pelanggan?->nama }}</td>
                        <td class="px-4 py-3">{{ $trx->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock' }}</td>
                        <td class="px-4 py-3">{{ $trx->tanggal_transaksi?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 font-medium">Rp {{ number_format((float) $trx->total_harga, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <x-ui.badge :variant="$trx->status->badgeVariant()">{{ $trx->status->label() }}</x-ui.badge>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layouts.app>
