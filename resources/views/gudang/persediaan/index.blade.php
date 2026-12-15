<x-layouts.app
    title="Persediaan Gudang"
    pageTitle="Persediaan gudang"
    pageDescription="Lihat jumlah yang bisa digunakan di tiap lokasi. Buka rincian untuk memeriksa alokasi dan karantina."
    :breadcrumbs="[['label' => 'Persediaan']]"
>
    <x-ui.card :padding="false">
        <div class="p-4 border-b border-[#E5E7EB]">
            <form method="GET" action="{{ route('gudang.persediaan.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <x-ui.input label="Cari Item" name="q" :value="$search" placeholder="Kode item, nama bahan, atau produk..." />
                </div>
                <div class="w-48">
                    <x-ui.select label="Jenis Item" name="jenis" placeholder="Semua Jenis" :selected="$jenis" :options="['bahan_baku' => 'Bahan Baku', 'ready_stock' => 'Ready Stock', 'custom' => 'Custom (Terikat Pesanan)']" />
                </div>
                <x-ui.button type="submit" variant="secondary" icon="search">Filter</x-ui.button>
                @if($search !== '' || $jenis !== '')
                    <x-ui.button :href="route('gudang.persediaan.index')" variant="ghost">Hapus filter</x-ui.button>
                @endif
            </form>
        </div>

        <x-ui.stock-list :balances="$persediaan" />
        <x-ui.pagination :paginator="$persediaan" />
    </x-ui.card>
</x-layouts.app>
