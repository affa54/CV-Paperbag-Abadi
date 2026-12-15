@props([
    'type' => 'info',
    'title' => null,
])

@php
    $styles = [
        'info' => ['bg' => 'bg-blue-50 border-blue-200 text-blue-900', 'icon' => 'info', 'iconColor' => 'text-[#2563EB]'],
        'success' => ['bg' => 'bg-green-50 border-green-200 text-green-900', 'icon' => 'check-circle-2', 'iconColor' => 'text-[#16A34A]'],
        'warning' => ['bg' => 'bg-amber-50 border-amber-200 text-amber-900', 'icon' => 'alert-triangle', 'iconColor' => 'text-[#D97706]'],
        'danger' => ['bg' => 'bg-red-50 border-red-200 text-red-900', 'icon' => 'alert-circle', 'iconColor' => 'text-[#DC2626]'],
    ];

    $style = $styles[$type] ?? $styles['info'];
@endphp

<div {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border px-4 py-3.5 text-sm ' . $style['bg']]) }} role="alert">
    <i data-lucide="{{ $style['icon'] }}" class="w-5 h-5 mt-0.5 shrink-0 {{ $style['iconColor'] }}"></i>
    <div class="flex-1 min-w-0">
        @if($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="text-sm leading-relaxed">
            {{ $slot }}
        </div>
    </div>
</div>
