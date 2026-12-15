<x-layouts.app
    title="Daftar Penjualan"
    pageTitle="Transaksi Penjualan"
    pageDescription="Pilih salah satu kartu pesanan untuk melanjutkan proses (unggah desain, persetujuan, pembayaran, atau pengiriman)."
    :breadcrumbs="[['label' => 'Transaksi Penjualan']]"
>
    @can('create', \App\Models\Penjualan::class)
        <x-slot:primaryAction>
            <x-ui.button :href="route('penjualan.ready-stock.create')" variant="secondary" icon="receipt">
                Buat Ready Stock
            </x-ui.button>
            <x-ui.button :href="route('penjualan.custom.create')" variant="primary" icon="sparkles">
                Buat Pesanan Custom
            </x-ui.button>
        </x-slot:primaryAction>
    @endcan

    <x-ui.card>
        <form method="GET" action="{{ route('penjualan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <x-ui.input label="Cari No. Penjualan / Nama Pelanggan" name="q" :value="$search" placeholder="Ketik nomor atau nama pelanggan..." />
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

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($transaksi as $trx)
            <x-ui.card>
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div>
                        <span class="text-xs font-bold text-[#333E5B]">{{ $trx->nomor_penjualan }}</span>
                        <span class="ml-1.5 text-[11px] font-semibold px-2 py-0.5 rounded bg-[#F6F7FB] border border-[#E5E7EB]">
                            {{ $trx->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock' }}
                        </span>
                    </div>
                    <x-ui.badge :variant="$trx->status->badgeVariant()">{{ $trx->status->label() }}</x-ui.badge>
                </div>

                <h3 class="text-base font-bold text-[#253047] truncate">{{ $trx->pelanggan?->nama }}</h3>
                <p class="text-xs text-[#6B7280] mt-0.5">
                    Tanggal {{ $trx->tanggal_transaksi?->format('d/m/Y') }} • {{ $trx->metode_penyerahan === 'dikirim' ? 'Dikirim' : 'Ambil Sendiri' }}
                </p>

                <div class="mt-4 p-3 rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] flex items-center justify-between">
                    <span class="text-xs text-[#6B7280]">Total Harga</span>
                    <span class="text-base font-bold text-[#253047]">Rp {{ number_format((float) $trx->total_harga, 0, ',', '.') }}</span>
                </div>

                <div class="mt-4 flex justify-end">
                    <x-ui.button :href="route('penjualan.show', $trx)" size="sm" variant="primary" class="w-full">
                        Buka & Proses Pesanan →
                    </x-ui.button>
                </div>
            </x-ui.card>
        @empty
            <div class="md:col-span-3">
                <x-ui.card><x-ui.empty-state icon="receipt" title="Belum ada transaksi penjualan" description="Klik Buat Ready Stock atau Buat Pesanan Custom di kanan atas." /></x-ui.card>
            </div>
        @endforelse
    </div>

    <div>{{ $transaksi->links() }}</div>
</x-layouts.app>
