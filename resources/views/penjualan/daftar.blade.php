<ul class="divide-y divide-line">
    @forelse($orders as $trx)
        <li>
            <a href="{{ route('penjualan.show', $trx) }}" class="work-link group">
                <div class="grid grid-cols-1 sm:grid-cols-[1.15fr_1fr_auto] gap-y-3 gap-x-5 sm:items-center flex-1">
                    <div>
                        <strong class="group-hover:underline">{{ $trx->pelanggan?->nama }}</strong>
                        <small>{{ $trx->tanggal_transaksi->format('d/m/Y') }}</small>
                        <details class="mt-1 text-xs text-slate-500" x-on:click.stop>
                            <summary class="w-fit cursor-pointer">Lihat detail</summary>
                            <span class="mt-1 block">Nomor pesanan {{ $trx->nomor_penjualan }}</span>
                        </details>
                    </div>
                    <div>
                        <span class="text-sm font-medium">{{ $trx->jenis_penjualan === 'custom' ? 'Custom' : 'Ready Stock' }}</span>
                        <small>{{ $trx->metode_penyerahan === 'dikirim' ? 'Dikirim' : 'Ambil sendiri' }}</small>
                        <strong class="mt-1 block text-sm text-[#253047]">Rp {{ number_format((float) $trx->total_harga, 0, ',', '.') }}</strong>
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
