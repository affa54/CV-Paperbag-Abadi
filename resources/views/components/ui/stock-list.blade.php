@props(['balances'])
@php
    $quantity = fn ($number) => rtrim(rtrim(number_format((float) $number, 4, ',', '.'), '0'), ',');
    $canViewLedger = !auth()->user()->hasRole(\App\Enums\RoleCode::KEPALA_PRODUKSI);
@endphp
<ul class="divide-y divide-line">
    @forelse($balances as $balance)
        @php
            $item = $balance->itemPersediaan;
            $unit = $item->satuan?->kode;
        @endphp
        <li class="px-5 py-4 text-sm">
            <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 items-start">
                <div>
                    <strong>{{ $item->namaTampil() }}</strong>
                    <p class="mt-1 text-xs text-slate-600">{{ ucfirst(str_replace('_', ' ', $item->jenis_item)) }} · {{ $balance->lokasiPenyimpanan?->nama }}</p>
                </div>
                <div class="text-right shrink-0">
                    <strong @class(['quantity text-base', 'text-emerald-800' => $balance->stok_tersedia > 0])>{{ $quantity($balance->stok_tersedia) }} {{ $unit }}</strong>
                    <p class="text-xs text-slate-600">Tersedia</p>
                </div>
            </div>
            @if($item->jenis_item === 'custom')
                <p class="text-xs mt-2 text-amber-900">Khusus pesanan asal</p>
            @endif
            @if($balance->stok_karantina > 0)
                <p class="text-xs mt-2 text-amber-900">{{ $quantity($balance->stok_karantina) }} {{ $unit }} dalam karantina</p>
            @endif
            <details class="mt-2 text-slate-700">
                <summary class="w-fit text-xs font-semibold py-1">Rincian stok</summary>
                <div class="bg-canvas rounded-lg p-4 mt-1">
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach(['Fisik'=>'stok_fisik','Layak'=>'stok_layak','Dialokasikan'=>'stok_teralokasi','Karantina'=>'stok_karantina'] as $label => $field)
                            <div><dt class="text-xs">{{ $label }}</dt><dd class="font-semibold mt-1">{{ $quantity($balance->$field) }} {{ $unit }}</dd></div>
                        @endforeach
                    </dl>
                    <p class="mt-3 text-xs">Stok tersedia dihitung dari stok layak setelah dikurangi alokasi.</p>
                </div>
                <p class="text-xs mt-3">{{ $item->kode_item }}
                    @if($canViewLedger)
                        · <a class="detail-link" href="{{ route('gudang.persediaan.kartu-stok', $item) }}">Kartu stok</a>
                    @endif
                </p>
            </details>
        </li>
    @empty
        <li><x-ui.empty-state icon="database" title="Tidak ada persediaan yang sesuai" /></li>
    @endforelse
</ul>
