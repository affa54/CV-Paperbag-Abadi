@props([
    'label' => null,
    'name' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => 'Pilih data...',
    'required' => false,
    'hint' => null,
])

@php
    $selectId = $attributes->get('id', uniqid('select-'));
    $key = trim(str_replace(['[', ']'], ['.', ''], $name ?? ''), '.');
    $hasError = $key && $errors->has($key);
    $currentValue = $name ? old($key, $selected) : $selected;
    $currentValue = is_scalar($currentValue) ? $currentValue : null;
@endphp

<div class="space-y-1.5">
    @if($label)
        <label for="{{ $selectId }}" class="block text-sm font-medium text-[#253047]">
            {{ $label }}
            @if($required)
                <span class="text-[#DC2626]" title="Wajib diisi">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @required($required)
        {{ $attributes->except('id')->merge([
                'aria-invalid' => $hasError ? 'true' : 'false',
                'aria-describedby' => $hasError || $hint ? $selectId.'-help' : null,
            'class' => 'w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-[#253047] focus:outline-none focus:ring-2 transition-colors '
                . ($hasError
                    ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/20'
                    : 'border-[#E5E7EB] focus:border-[#333E5B] focus:ring-[#333E5B]/20'),
        ]) }}
    >
        @if($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $currentValue === (string) $optionValue)>
                {{ $optionLabel }}
            </option>
        @endforeach
        {{ $slot }}
    </select>

    @if($hasError)
        <p id="{{ $selectId }}-help" class="text-xs font-medium text-[#DC2626]">{{ $errors->first($key) }}</p>
    @elseif($hint)
        <p id="{{ $selectId }}-help" class="text-xs text-[#6B7280]">{{ $hint }}</p>
    @endif
</div>
