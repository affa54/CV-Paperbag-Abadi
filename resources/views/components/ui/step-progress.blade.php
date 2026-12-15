@props([
    'steps' => [],
    'currentStep' => 1,
    'hintTitle' => null,
    'hintText' => null,
])

<div class="bg-white rounded-xl border border-[#E5E7EB] p-5 space-y-4">
    <div class="grid grid-cols-2 sm:grid-cols-{{ min(6, max(2, count($steps))) }} gap-2">
        @foreach($steps as $index => $label)
            @php
                $stepNumber = $index + 1;
                $isDone = $stepNumber < $currentStep;
                $isCurrent = $stepNumber === $currentStep;
            @endphp
            <div @class([
                'flex items-center gap-2.5 px-3 py-2.5 rounded-lg border text-xs transition-colors',
                'bg-[#333E5B] text-white border-[#333E5B] font-semibold' => $isCurrent,
                'bg-green-50 text-[#16A34A] border-green-200 font-medium' => $isDone,
                'bg-[#F6F7FB] text-[#6B7280] border-[#E5E7EB]' => ! $isCurrent && ! $isDone,
            ])>
                <span @class([
                    'flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold',
                    'bg-[#F4C542] text-[#253047]' => $isCurrent,
                    'bg-[#16A34A] text-white' => $isDone,
                    'bg-white text-[#6B7280] border border-[#E5E7EB]' => ! $isCurrent && ! $isDone,
                ])>
                    @if($isDone)
                        ✓
                    @else
                        {{ $stepNumber }}
                    @endif
                </span>
                <span class="truncate">{{ $label }}</span>
            </div>
        @endforeach
    </div>

    @if($hintTitle || $hintText)
        <div class="rounded-lg bg-[#F6F7FB] border border-[#E5E7EB] px-4 py-3 flex items-start gap-3">
            <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#F4C542] text-[#253047] mt-0.5">
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </div>
            <div class="text-sm">
                @if($hintTitle)
                    <p class="font-semibold text-[#253047]">{{ $hintTitle }}</p>
                @endif
                @if($hintText)
                    <p class="text-xs text-[#6B7280] mt-0.5 leading-relaxed">{{ $hintText }}</p>
                @endif
            </div>
        </div>
    @endif
</div>
