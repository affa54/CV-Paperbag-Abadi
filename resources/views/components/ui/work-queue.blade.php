@props(['items', 'title' => 'Perlu ditindaklanjuti'])
@php($active = array_filter($items, fn ($item) => $item[0] > 0))
<section {{ $attributes->class(['bg-white rounded-xl border border-line overflow-hidden']) }}>
    @if($active)
        <h2 class="font-bold tracking-tight px-5 pt-5 pb-2">{{ $title }}</h2>
        <ul class="divide-y divide-line">
            @foreach($active as [$count, $label, $url])
                <li>
                    <a class="work-link group" href="{{ $url }}">
                        <span class="flex gap-3 items-center">
                            <span class="min-w-8 rounded-lg bg-amber-50 py-1 px-2 text-center font-bold text-amber-950 quantity">{{ number_format($count, 0, ',', '.') }}</span>
                            <strong>{{ $label }}</strong>
                        </span>
                        <i data-lucide="chevron-right" class="size-4 shrink-0 text-slate-500 group-hover:text-ink"></i>
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <p class="flex gap-2 p-5 items-center text-sm"><i data-lucide="check-circle-2" class="size-5 text-emerald-700"></i>Tidak ada antrean yang perlu ditindaklanjuti.</p>
    @endif
    @if(count($active) < count($items))
        <details class="border-t border-line text-sm text-slate-600">
            <summary class="px-5 py-3 hover:text-ink">Lihat kategori tanpa antrean</summary>
            <ul class="px-5 pb-4 space-y-2">
                @foreach($items as [$count, $label, $url])
                    @if(!$count)
                        <li><a href="{{ $url }}" class="hover:underline">{{ $label }}</a> · 0</li>
                    @endif
                @endforeach
            </ul>
        </details>
    @endif
</section>
