<ul class="divide-y divide-line">
    @forelse($orders as $trx)
        <li>
            <a href="{{ route('penjualan.show', $trx) }}" class="work-link group !py-3.5">
                <div class="grid min-w-0 flex-1 grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-[minmax(0,1.25fr)_minmax(10rem,1fr)_auto] sm:items-center">
                    <div>
                        <strong class="group-hover:underline">{{ $trx->pelanggan?->nama }}</strong>
                        <small>{{ $trx->tanggal_transaksi->format('d/m/Y') }}</small>
                    </div>
                    <div>
                        <span class="text-sm font-medium">{{ $trx->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock' }}</span>
                        <small>{{ $trx->metode_penyerahan === 'dikirim' ? 'Dikirim' : 'Ambil sendiri' }}</small>
                        <strong class="mt-1 block text-sm tabular-nums text-[#253047]">Rp {{ number_format((float) $trx->total_harga, 0, ',', '.') }}</strong>
                    </div>
                    <div class="sm:text-right">
                        <x-ui.badge :variant="$trx->status->badgeVariant()">{{ $trx->status->label() }}</x-ui.badge>
                    </div>
                </div>
                <i data-lucide="chevron-right" class="size-4 shrink-0"></i>
            </a>
        </li>
    @empty
        <li><x-ui.empty-state icon="receipt" title="Tidak ada transaksi yang sesuai" description="Pesanan yang sudah disimpan akan tampil di sini." /></li>
    @endforelse
</ul>
