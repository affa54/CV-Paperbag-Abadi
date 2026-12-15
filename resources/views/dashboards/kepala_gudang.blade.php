<x-layouts.app
    title="Ringkasan Gudang"
    pageTitle="Pengendalian stok"
    pageDescription="Tinjau persediaan dan kebutuhan produksi sebelum memesan bahan."
    :breadcrumbs="[['label' => 'Ringkasan Gudang']]"
>
    <x-slot:primaryAction>
        <x-ui.button :href="route('gudang.pr.index')" variant="primary" icon="file-plus">
            Buat permintaan pembelian
        </x-ui.button>
    </x-slot:primaryAction>

    <x-ui.work-queue :items="[
        [$stats['pembatalan_menunggu'], 'Pembatalan perlu diperiksa', route('gudang.pembatalan.index')],
        [$stats['pr_draf'], 'Draf permintaan pembelian', route('gudang.pr.index')],
        [$stats['opname_draf'], 'Draf penghitungan stok', route('gudang.opname.index')],
        [$stats['po_terbuka'], 'Pesanan pemasok belum selesai', route('gudang.po.index')],
    ]" />
    <x-ui.stock-alerts :materials="$bahanMenipis" />
</x-layouts.app>
