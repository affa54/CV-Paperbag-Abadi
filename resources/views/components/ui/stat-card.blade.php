@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'layers',
    'tone' => 'default',
])

@php
    $iconBg = match ($tone) {
        'warning' => 'bg-amber-50 text-[#D97706] border-amber-200',
        'danger' => 'bg-red-50 text-[#DC2626] border-red-200',
        'success' => 'bg-green-50 text-[#16A34A] border-green-200',
        'info' => 'bg-blue-50 text-[#2563EB] border-blue-200',
        default => 'bg-[#F6F7FB] text-[#333E5B] border-[#E5E7EB]',
    };
@endphp

<div class="bg-white rounded-xl border border-[#E5E7EB] p-5 flex items-start justify-between gap-4">
    <div class="min-w-0">
        <p class="text-xs font-medium uppercase tracking-wide text-[#6B7280]">{{ $label }}</p>
        <p class="mt-2 text-2xl font-bold text-[#253047] tracking-tight">{{ $value }}</p>
        @if($hint)
            <p class="mt-1 text-xs text-[#6B7280]">{{ $hint }}</p>
        @endif
    </div>
    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border {{ $iconBg }}">
        <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
    </div>
</div>
