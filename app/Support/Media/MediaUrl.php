<?php

namespace App\Support\Media;

use Illuminate\Support\Facades\Storage;

/**
 * URL pública de uma imagem do disco "public".
 * Caminhos "wp/..." são imagens do WordPress ainda não convertidas: não têm URL.
 */
final class MediaUrl
{
    public static function for(?string $path): ?string
    {
        if ($path === null || $path === '' || str_starts_with($path, 'wp/')) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Variante redimensionada gerada pelo ImageOptimizer
     * (works/1/cover-abc.webp -> works/1/cover-400-abc.webp), se existir.
     */
    public static function variant(?string $path, int $width): ?string
    {
        if (! $path || ! preg_match('/^(.*)-([0-9a-f]{10})\.webp$/', $path, $m)) {
            return self::for($path);
        }

        $variant = "{$m[1]}-{$width}-{$m[2]}.webp";

        return Storage::disk('public')->exists($variant) ? self::for($variant) : self::for($path);
    }
}
