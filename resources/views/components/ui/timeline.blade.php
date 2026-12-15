@props([
    'items' => [],
])

@if(count($items) > 0)
    <ol class="relative border-l border-[#E5E7EB] ml-3 space-y-5">
        @foreach($items as $item)
            <li class="ml-6">
                <span class="absolute -left-2.5 flex h-5 w-5 items-center justify-center rounded-full bg-white border-2 border-[#333E5B]">
                    <span class="h-2 w-2 rounded-full bg-[#F4C542]"></span>
                </span>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold text-[#253047]">{{ $item['title'] ?? '-' }}</h4>
                    @if(! empty($item['time']))
                        <time class="text-xs text-[#6B7280]">{{ $item['time'] }}</time>
                    @endif
                </div>
                @if(! empty($item['description']))
                    <p class="mt-1 text-sm text-[#6B7280]">{{ $item['description'] }}</p>
                @endif
                @if(! empty($item['actor']))
                    <p class="mt-1 text-xs text-[#6B7280]">Oleh: <span class="font-medium text-[#253047]">{{ $item['actor'] }}</span></p>
                @endif
            </li>
        @endforeach
    </ol>
@else
    <x-ui.empty-state
        icon="history"
        title="Belum ada riwayat aktivitas"
        description="Perkembangan dokumen akan tercatat otomatis di sini."
    />
@endif
