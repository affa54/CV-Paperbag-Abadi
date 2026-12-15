@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => 'Data yang relevan akan tampil di sini setelah transaksi berjalan.',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-10 px-4']) }}>
    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#F6F7FB] border border-[#E5E7EB] text-[#6B7280] mb-3">
        <i data-lucide="{{ $icon }}" class="w-6 h-6"></i>
    </div>
    <h3 class="text-sm font-semibold text-[#253047]">{{ $title }}</h3>
    <p class="mt-1 max-w-sm text-xs text-[#6B7280] leading-relaxed">{{ $description }}</p>
    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>
