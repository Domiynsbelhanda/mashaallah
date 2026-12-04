<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CapturedImage
{
    /** Enregistre une image data-URL (JPEG/PNG/WebP) et renvoie son chemin, ou null. */
    public static function store(?string $dataUrl, string $disk, string $directory, ?string $prefix = null): ?string
    {
        if (! $dataUrl || ! preg_match('#^data:image/(jpeg|png|webp);base64,#', $dataUrl, $m)) {
            return null;
        }

        $binary = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
        if ($binary === false || strlen($binary) > 12 * 1024 * 1024 || @getimagesizefromstring($binary) === false) {
            return null;
        }

        $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
        $path = trim($directory, '/').'/'.($prefix ? Str::slug($prefix).'-' : '').now()->format('Ymd-His').'-'.Str::random(6).'.'.$ext;
        Storage::disk($disk)->put($path, $binary);

        return $path;
    }
}
