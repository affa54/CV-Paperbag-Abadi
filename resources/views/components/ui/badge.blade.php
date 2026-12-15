@props([
    'variant' => 'gray',
])

@php
    $styles = [
        'gray' => 'bg-gray-100 text-gray-700 border-gray-200',
        'yellow' => 'bg-amber-50 text-[#D97706] border-amber-200',
        'blue' => 'bg-blue-50 text-[#2563EB] border-blue-200',
        'purple' => 'bg-purple-50 text-purple-700 border-purple-200',
        'green' => 'bg-green-50 text-[#16A34A] border-green-200',
        'red' => 'bg-red-50 text-[#DC2626] border-red-200',
    ];
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap '
        . ($styles[$variant] ?? $styles['gray']),
]) }}>
    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
    {{ $slot }}
</span>
