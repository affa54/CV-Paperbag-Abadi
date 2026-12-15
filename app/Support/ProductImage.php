<?php

namespace App\Support;

use App\Models\Produk;
use Illuminate\Support\Facades\Storage;

class ProductImage
{
    public static function source(Produk $product, bool $forPrint = false): string
    {
        $path = $product->foto_path;
        $disk = PrivateFile::disk($path);
        if ($disk && str_starts_with($path, 'produk/') && ! str_ends_with(strtolower($path), '.pdf')) {
            if (! $forPrint) {
                return route('berkas', ['produk', $product->id]);
            }

            $file = Storage::disk($disk);
            $image = $file->get($path);
            $mime = $file->mimeType($path);
            if ($image && str_starts_with($mime, 'image/')) {
                return 'data:'.$mime.';base64,'.base64_encode($image);
            }
        }

        $color = mb_strtolower($product->warna_default ?: $product->bahan_utama);
        $palette = match (true) {
            str_contains($color, 'navy') => ['#384b72', '#25344f', '#172337', '#e7d8b9'],
            str_contains($color, 'hijau') => ['#91ad99', '#698575', '#475f55', '#eee6ce'],
            str_contains($color, 'kuning') => ['#f4c542', '#d99b2c', '#a96918', '#333e5b'],
            str_contains($color, 'merah muda') => ['#edb2b0', '#cb8484', '#9e555c', '#944e54'],
            str_contains($color, 'terakota') => ['#ca7655', '#994d35', '#753824', '#f2dbbc'],
            str_contains($color, 'hitam') => ['#393b40', '#24252a', '#15161a', '#bda16c'],
            str_contains($color, 'kraft'), str_contains($color, 'coklat') => ['#d8ac77', '#af7c48', '#83542e', '#946135'],
            default => ['#fcfcfc', '#c6d0dc', '#8e9bad', '#8c98ac'],
        };

        $ratio = (float) $product->panjang_cm / max(1, (float) $product->tinggi_cm);
        $width = (int) round(min(162, max(92, ($ratio ?: 0.84) * 136)));
        $height = (int) round(min(136, max(92, $width / ($ratio ?: 0.84))));
        $depth = (int) min(60, max(30, ($product->lebar_cm ?: 10) * 3.6));
        $svg = view('components.ui.paperbag', compact('palette', 'width', 'height', 'depth'))->render();

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
