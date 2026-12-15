<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PrivateFile
{
    public static function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'local');
        if (! $path) {
            throw new RuntimeException('Berkas tidak dapat disimpan.');
        }
        DB::afterRollBack(fn () => Storage::disk('local')->delete($path));

        return $path;
    }

    public static function disk(?string $path): ?string
    {
        if (! $path || str_contains($path, '..') || ! preg_match('~^[a-zA-Z0-9_/-]+[.](pdf|png|jpe?g|webp)$~iD', $path)) {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            $storage = Storage::disk($disk);
            if ($storage->exists($path) && in_array($storage->mimeType($path), ['image/png', 'image/jpeg', 'image/webp', 'application/pdf'], true)) {
                return $disk;
            }
        }

        return null;
    }
}
