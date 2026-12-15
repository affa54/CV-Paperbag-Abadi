@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
    'suffix' => null,
])

@php
    $inputId = $attributes->get('id', uniqid('input-'));
    $key = trim(str_replace(['[', ']'], ['.', ''], $name ?? ''), '.');
    $hasError = $key && $errors->has($key);
    $resolvedValue = $name ? old($key, $value) : $value;
@endphp

<div class="space-y-1.5">
    @if($label)
        <label for="{{ $inputId }}" class="block text-sm font-medium text-[#253047]">
            {{ $label }}
            @if($required)
                <span class="text-[#DC2626]" title="Wajib diisi">*</span>
            @endif
        </label>
    @endif

    <div class="relative flex items-center">
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if(! in_array($type, ['password', 'file']) && is_scalar($resolvedValue)) value="{{ $resolvedValue }}" @endif
            @required($required)
            {{ $attributes->except('id')->merge([
                'aria-invalid' => $hasError ? 'true' : 'false',
                'aria-describedby' => $hasError || $hint ? $inputId.'-help' : null,
                'class' => 'w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-[#253047] placeholder-[#6B7280]/70 focus:outline-none focus:ring-2 transition-colors '
                    . ($suffix ? 'pr-16 ' : '')
                    . ($hasError
                        ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/20'
                        : 'border-[#E5E7EB] focus:border-[#333E5B] focus:ring-[#333E5B]/20'),
            ]) }}
        >

        @if($suffix)
            <span class="absolute right-3 text-xs font-medium text-[#6B7280] pointer-events-none">
                {{ $suffix }}
            </span>
        @endif
    </div>

    @if($hasError)
        <p id="{{ $inputId }}-help" class="text-xs font-medium text-[#DC2626]">{{ $errors->first($key) }}</p>
    @elseif($hint)
        <p id="{{ $inputId }}-help" class="text-xs text-[#6B7280]">{{ $hint }}</p>
    @endif
</div>
