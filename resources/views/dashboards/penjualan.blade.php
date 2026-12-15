<x-layouts.app
    title="Ringkasan Penjualan"
    pageTitle="Pesanan pelanggan"
    pageDescription="Pilih Ready Stock untuk barang tersedia atau Custom untuk pesanan dengan desain pelanggan."
    :breadcrumbs="[['label' => 'Ringkasan Penjualan']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('penjualan.ready-stock.create')" variant="secondary" icon="receipt">
            Buat Ready Stock
        </x-ui.button>
        <x-ui.button :href="route('penjualan.custom.create')" variant="primary" icon="plus">
            Buat Custom
        </x-ui.button>
    </x-slot:primaryAction>

    <x-ui.work-queue title="Perlu ditindaklanjuti" :items="[
        [$stats['menunggu_persetujuan'], 'Pesanan menunggu persetujuan pelanggan', route('penjualan.index', ['status'=>'menunggu_persetujuan_pelanggan'])],
        [$stats['siap_atau_dikirim'], 'Pesanan perlu konfirmasi penerimaan', route('penjualan.index')],
        [$stats['draf'], 'Draf belum disahkan', route('penjualan.index', ['status'=>'draf'])],
    ]" />
    <x-ui.card title="Pesanan terbaru" :padding="false">
        <x-slot:actions><a class="detail-link text-sm" href="{{ route('penjualan.index') }}">Semua transaksi</a></x-slot:actions>
        @include('penjualan.daftar', ['orders' => $transaksiTerbaru])
    </x-ui.card>
    <p class="text-sm text-slate-600">{{ $stats['dalam_proses'] }} pesanan diproses · <a class="detail-link" href="{{ route('master.pelanggan.index') }}">{{ $stats['total_pelanggan'] }} pelanggan aktif</a></p>
</x-layouts.app>
