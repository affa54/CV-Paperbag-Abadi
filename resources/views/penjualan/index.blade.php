<x-layouts.app
    title="Daftar Penjualan"
    pageTitle="Transaksi Penjualan"
    pageDescription="Buka pesanan untuk melihat pembayaran, persetujuan, dan pengiriman."
    :breadcrumbs="[['label' => 'Transaksi Penjualan']]"
>
    @can('create', \App\Models\Penjualan::class)
        <x-slot:primaryAction>
            <x-ui.button :href="route('penjualan.ready-stock.create')" variant="secondary" icon="receipt">
                Buat Ready Stock
            </x-ui.button>
            <x-ui.button :href="route('penjualan.custom.create')" variant="primary" icon="plus">
                Buat Pesanan Custom
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <x-ui.card>
        <form method="GET" action="{{ route('penjualan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <x-ui.input label="Nomor atau nama pelanggan" name="q" :value="$search" placeholder="Ketik nomor atau nama pelanggan..." />
            </div>
            <x-ui.select label="Jenis" name="jenis" placeholder="Semua Jenis" :selected="$jenis" :options="['ready_stock' => 'Ready Stock', 'custom' => 'Custom']" />
            <x-ui.select
                label="Status"
                name="status"
                placeholder="Semua Status"
                :selected="$status"
                :options="collect(\App\Enums\StatusPenjualan::cases())->mapWithKeys(fn($s) => [$s->value => $s->label()])->toArray()"
            />
            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary" icon="search" class="flex-1">Cari</x-ui.button>
                @if($search !== '' || $jenis !== '' || $status !== '')
                    <x-ui.button :href="route('penjualan.index')" variant="ghost">Reset</x-ui.button>
                @endif
            </div>
        </form>
    </x-ui.card>

    <x-ui.card title="Hasil pencarian ({{ $transaksi->total() }})" :padding="false">
        @include('penjualan.daftar', ['orders' => $transaksi])
    </x-ui.card>

    <div>{{ $transaksi->links() }}</div>
</x-layouts.app>
