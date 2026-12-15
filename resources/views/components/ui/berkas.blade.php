@props(['jenis', 'id', 'path', 'label', 'compact' => false])
@if(\App\Support\PrivateFile::disk($path))
    <a class="block text-sm font-medium text-blue-800 underline underline-offset-2 break-words" href="{{ route('berkas', [$jenis, $id]) }}" target="_blank" rel="noopener">
        @unless(str_ends_with(strtolower($path), '.pdf'))
            <img loading="lazy" class="{{ $compact ? 'w-20 h-16 object-contain rounded bg-canvas' : 'reference-image' }}" src="{{ route('berkas', [$jenis, $id]) }}" alt="{{ $label }}">
        @endunless
        @if(!$compact || str_ends_with(strtolower($path), '.pdf')) {{ $label }} @endif
    </a>
@else
    <span class="inline-flex items-center justify-center text-center bg-canvas text-xs text-slate-600 border border-line rounded p-2 {{ $compact ? 'w-20 h-16' : '' }}">
        {{ $jenis === 'produk' ? 'Foto belum tersedia' : 'Berkas belum tersedia' }}
    </span>
@endif
