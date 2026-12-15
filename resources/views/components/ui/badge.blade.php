@props([
    'variant' => 'gray',
])

@php
    $styles = [
        'gray' => 'bg-gray-100 text-gray-700 border-gray-200',
        'yellow' => 'bg-amber-50 text-amber-900 border-amber-200',
        'blue' => 'bg-blue-50 text-blue-800 border-blue-200',
        'purple' => 'bg-purple-50 text-purple-700 border-purple-200',
        'green' => 'bg-green-50 text-emerald-800 border-green-200',
        'red' => 'bg-red-50 text-red-800 border-red-200',
    ];
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs leading-normal font-semibold '
        . ($styles[$variant] ?? $styles['gray']),
]) }}>
    {{ $slot }}
</span>
