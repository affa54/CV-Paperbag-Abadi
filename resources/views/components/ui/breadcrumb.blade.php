@props([
    'items' => [],
])

<nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-sm text-[#6B7280]">
    <a href="{{ route('dashboard') }}" class="hover:text-[#333E5B] transition-colors flex items-center gap-1">
        <i data-lucide="home" class="w-4 h-4"></i>
        <span class="sr-only">Beranda</span>
    </a>

    @foreach($items as $item)
        @if(!$loop->last)<span class="hidden sm:contents">@endif
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#6B7280]/60 shrink-0"></i>
        @if(! empty($item['url']) && ! $loop->last)
            <a href="{{ $item['url'] }}" class="hover:text-[#333E5B] transition-colors truncate max-w-[180px]">
                {{ $item['label'] }}
            </a>
        @else
            <span class="font-medium text-[#253047] truncate max-w-[240px]">
                {{ $item['label'] }}
            </span>
        @endif
            @if(!$loop->last)</span>@endif
    @endforeach
</nav>
