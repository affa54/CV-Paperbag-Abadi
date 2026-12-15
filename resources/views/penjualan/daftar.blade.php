<ul class="divide-y divide-line">
    @forelse($orders as $trx)
        <li>
            <a href="{{ route('penjualan.show', $trx) }}" class="work-link group">
                <div class="grid grid-cols-1 sm:grid-cols-[1.15fr_1fr_auto] gap-y-3 gap-x-5 sm:items-center flex-1">
                    <div>
                        <strong class="group-hover:underline">{{ $trx->pelanggan?->nama }}</strong>
                        <small>{{ $trx->nomor_penjualan }} · {{ $trx->tanggal_transaksi->format('d/m/Y') }}</small>
                    </div>
                    <div>
                        <span class="text-sm font-medium">{{ $trx->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock' }}</span>
                        <small>{{ $trx->metode_penyerahan === 'dikirim' ? 'Dikirim' : 'Ambil sendiri' }} · Rp {{ number_format((float) $trx->total_harga, 0, ',', '.') }}</small>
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
