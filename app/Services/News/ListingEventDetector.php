<?php

namespace App\Services\News;

/**
 * Flags headlines that announce an IPO, listing, delisting or suspension (NEWS-5).
 * Keywords come from config('news.listing_keywords'); matching is case-insensitive and whole word or phrase.
 */
class ListingEventDetector
{
    private ?string $pattern = null;

    public function matches(string $headline): bool
    {
        return preg_match($this->pattern(), $headline) === 1;
    }

    private function pattern(): string
    {
        if ($this->pattern !== null) {
            return $this->pattern;
        }

        $keywords = array_map(
            fn (string $keyword): string => str_replace(' ', '\s+', preg_quote(trim($keyword), '/')),
            array_filter((array) config('news.listing_keywords', []), fn ($keyword) => trim((string) $keyword) !== ''),
        );

        return $this->pattern = $keywords === []
            ? '/(*FAIL)/'
            : '/(?<![\p{L}\p{N}])(?:'.implode('|', $keywords).')(?![\p{L}\p{N}])/iu';
    }
}
