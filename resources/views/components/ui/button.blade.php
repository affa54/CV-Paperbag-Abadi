@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'disabled' => false,
])

@php
    $variants = [
        'primary' => 'bg-[#333E5B] text-white hover:bg-[#283149] border border-[#333E5B]',
        'accent' => 'bg-[#F4C542] text-[#253047] hover:bg-[#e5b532] border border-[#F4C542] font-semibold',
        'secondary' => 'bg-white text-[#253047] hover:bg-gray-50 border border-[#E5E7EB]',
        'danger' => 'bg-[#DC2626] text-white hover:bg-red-700 border border-[#DC2626]',
        'ghost' => 'bg-transparent text-[#333E5B] hover:bg-gray-100 border border-transparent',
    ];

    $sizes = [
        'sm' => 'px-3 py-2 text-xs rounded-lg gap-1.5',
        'md' => 'px-4 py-2.5 text-sm rounded-lg gap-2',
        'lg' => 'px-5 py-3 text-sm rounded-xl gap-2',
    ];

    $classes = 'inline-flex items-center justify-center font-semibold transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#333E5B]/30 disabled:opacity-50 disabled:cursor-not-allowed '
        . ($variants[$variant] ?? $variants['primary']) . ' '
        . ($sizes[$size] ?? $sizes['md']);
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon)
            <i data-lucide="{{ $icon }}" class="w-4 h-4 shrink-0"></i>
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon)
            <i data-lucide="{{ $icon }}" class="w-4 h-4 shrink-0"></i>
        @endif
        {{ $slot }}
    </button>
@endif
