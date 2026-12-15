@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-[#E5E7EB]']) }}>
    @if($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-[#E5E7EB]">
            <div>
                @if($title)
                    <h2 class="text-base font-bold tracking-tight text-[#253047]">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <p class="mt-1 text-sm text-slate-600">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @class(['p-5' => $padding])>
        {{ $slot }}
    </div>
</div>
