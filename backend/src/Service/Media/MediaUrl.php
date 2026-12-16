<?php

namespace App\Service\Media;

/**
 * Adds the art version to generated picture URLs: "/media/covers/x.svg" -> "/media/covers/x.svg?v=3".
 *
 * Browsers keep pictures in their cache. When we change how covers are drawn, we raise
 * CoverArt::VERSION, every picture URL changes, and browsers load the new pictures at once
 * instead of showing the old ones from their cache.
 */
final class MediaUrl
{
    public static function versioned(?string $url): ?string
    {
        if (null === $url || !str_starts_with($url, '/media/') || str_contains($url, '?')) {
            return $url;
        }

        return $url.'?v='.CoverArt::VERSION;
    }
}
