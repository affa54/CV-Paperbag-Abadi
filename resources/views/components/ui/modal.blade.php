@props([
    'name',
    'title' => 'Konfirmasi Tindakan',
    'maxWidth' => 'md',
])

@php
    $widths = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-lg',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
    ];
@endphp

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#253047]/50"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-on:click.outside="open = false"
        class="w-full {{ $widths[$maxWidth] ?? $widths['md'] }} rounded-xl bg-white border border-[#E5E7EB] overflow-hidden"
    >
        <div class="flex items-center justify-between px-5 py-4 border-b border-[#E5E7EB]">
            <h3 class="text-base font-semibold text-[#253047]">{{ $title }}</h3>
            <button type="button" x-on:click="open = false" class="p-1 rounded-lg text-[#6B7280] hover:bg-gray-100 hover:text-[#253047]">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div class="p-5">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2 px-5 py-3.5 bg-[#F6F7FB] border-t border-[#E5E7EB]">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
