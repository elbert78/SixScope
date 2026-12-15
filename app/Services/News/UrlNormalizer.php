<?php

namespace App\Services\News;

/**
 * Canonical form of a News Item URL for deduplication (NEWS-3): trimmed, no fragment, no utm_* parameters.
 */
class UrlNormalizer
{
    public static function normalize(string $url): string
    {
        $url = trim($url);
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return $url;
        }

        $query = '';

        if (isset($parts['query']) && $parts['query'] !== '') {
            $kept = array_filter(
                explode('&', $parts['query']),
                fn (string $pair): bool => $pair !== '' && ! str_starts_with(strtolower($pair), 'utm_'),
            );
            $query = $kept === [] ? '' : '?'.implode('&', $kept);
        }

        return strtolower($parts['scheme']).'://'
            .(isset($parts['user']) ? $parts['user'].(isset($parts['pass']) ? ':'.$parts['pass'] : '').'@' : '')
            .strtolower($parts['host'])
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .($parts['path'] ?? '')
            .$query;
    }

    public static function hash(string $normalizedUrl): string
    {
        return sha1($normalizedUrl);
    }
}
