<?php

namespace App\Support;

class CmsMedia
{
    public static function url(?string $path, string $fallback = 'images/demo/hero-campus.jpg'): string
    {
        if ($path === null || trim($path) === '' || $path === 'placeholder.jpg') {
            return asset($fallback);
        }

        $trimmed = ltrim(trim($path), '/');

        if (str_starts_with($trimmed, 'images/')) {
            return asset($trimmed);
        }

        return route('files.public-asset', ['file' => $trimmed]);
    }
}

