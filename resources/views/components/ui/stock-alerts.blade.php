@props(['materials'])
<x-ui.card id="bahan-menipis" title="Bahan di bawah batas minimum" :padding="false">
    <x-slot:actions>
        <x-ui.button :href="route('gudang.rekomendasi.index')" size="sm" variant="secondary">Lihat rekomendasi</x-ui.button>
    </x-slot:actions>
    <ul class="divide-y divide-line">
        @forelse($materials as $material)
            <li>
                <a class="work-link flex-wrap" href="{{ route('gudang.persediaan.index', ['q' => $material->nama, 'jenis' => 'bahan_baku']) }}">
                    <span class="flex-1 min-w-40">
                        <strong>{{ $material->nama }}</strong>
                        <small>{{ $material->kode_bahan }}</small>
                    </span>
                    <div class="w-full sm:w-1/2">
                        <p class="mb-2">
                            <strong>{{ rtrim(rtrim(number_format($material->stok_tersedia, 4, ',', '.'), '0'), ',') }} {{ $material->satuan->kode }}</strong>
                            tersedia · min. {{ rtrim(rtrim(number_format($material->stok_minimum, 4, ',', '.'), '0'), ',') }} {{ $material->satuan->kode }}
                        </p>
                        <progress class="quantity-track" aria-label="Stok tersedia terhadap batas minimum" max="{{ max(1e-4, (float)$material->stok_minimum) }}" value="{{ max(0, $material->stok_tersedia) }}"></progress>
                    </div>
                    <i data-lucide="chevron-right" class="size-4 hidden sm:block"></i>
                </a>
            </li>
        @empty
            <li class="p-5 text-sm text-slate-600">Semua bahan aktif memenuhi batas minimum.</li>
        @endforelse
    </ul>
    @if($materials->hasPages())
        <x-ui.pagination :paginator="$materials" />
    @endif
</x-ui.card>
