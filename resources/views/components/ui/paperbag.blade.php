@php
    [$front, $side, $inside, $handle] = $palette;
    $x = (320 - $width - $depth) / 2;
    $y = 207 - $height;
    $left = round($width * .25);
    $right = $width - $left;
    $half = $depth / 2;
@endphp
<svg xmlns="http://www.w3.org/2000/svg" width="320" height="240" viewBox="0 0 320 240">
    <ellipse cx="166" cy="207" rx="{{ ($width + $depth) / 2 + 17 }}" ry="9" fill="#e5e2da"/>
    <g transform="translate({{ $x }} {{ $y }})">
        <path d="M0 0 l{{ $depth }} -14 {{ $width }} 10 -{{ $depth }} 16 Z" fill="{{ $inside }}"/>
        <path d="M{{ $depth + $left }} -8 v-12 c0 -47 {{ $right - $left }} -42 {{ $right - $left }} 4 v13" stroke="{{ $side }}" stroke-width="5" fill="none"/>
        <path d="M0 0 l{{ $width }} 12 v{{ $height }} l-{{ $width }} -17 Z" fill="{{ $front }}"/>
        <path d="M0 0 l{{ $width }} 12 v2 L0 1 Z" fill="{{ $side }}"/>
        <g transform="translate({{ $width }} 12)">
            <path d="M0 0 l{{ $depth }} -16 v{{ $height - 4 }} l-{{ $depth }} 20 Z" fill="{{ $side }}"/>
            <path d="M{{ $half }} -8 v{{ $height - 25 }} L0 {{ $height }} L{{ $depth }} {{ $height - 20 }} L{{ $half }} {{ $height - 33 }}" stroke="{{ $inside }}" stroke-width="1.1" fill="none"/>
            <path d="M0 0 l{{ $depth }} -16 v2 L0 2 Z" fill="{{ $inside }}"/>
        </g>
        <circle cx="{{ $left }}" cy="18" r="4" fill="{{ $inside }}"/>
        <circle cx="{{ $right }}" cy="24" r="4" fill="{{ $inside }}"/>
        <path d="M{{ $left }} 18 V-2 c0 -53 {{ $right - $left }} -47 {{ $right - $left }} 5 v21" stroke="{{ $handle }}" stroke-linecap="round" stroke-width="5" fill="none"/>
    </g>
</svg>
