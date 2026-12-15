@props([
    'steps' => [],
    'currentStep' => 1,
    'hintTitle' => null,
    'hintText' => null,
])
<section class="rounded-xl bg-white border border-line p-5 space-y-3">
    <div class="flex gap-1.5" aria-hidden="true">
        @foreach($steps as $label)
            <span @class(['h-1.5 flex-1 rounded-sm', 'bg-brand' => $loop->iteration < $currentStep, 'bg-accent' => $loop->iteration === $currentStep, 'bg-slate-100' => $loop->iteration > $currentStep])></span>
        @endforeach
    </div>
    <div class="text-sm">
        <h2 class="font-bold">{{ $hintTitle }}</h2>
        <p class="text-slate-600 mt-1">{{ $hintText }}</p>
    </div>
    {{ $slot }}
    <details class="text-sm text-slate-600">
        <summary>Lihat semua tahap</summary>
        <ol class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($steps as $label)
                <li @class(['font-semibold text-ink' => $loop->iteration === $currentStep])>
                    {{ $loop->iteration }}. {{ $label }}
                    @if($loop->iteration < $currentStep) · Selesai @elseif($loop->iteration === $currentStep) · Saat ini @endif
                </li>
            @endforeach
        </ol>
    </details>
</section>
