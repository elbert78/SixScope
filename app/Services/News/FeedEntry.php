<?php

namespace App\Services\News;

use Carbon\CarbonImmutable;

/**
 * One parsed feed entry. Headline and snippet are already cleaned; the URL is the raw feed value.
 */
final readonly class FeedEntry
{
    public function __construct(
        public string $headline,
        public ?string $snippet,
        public string $url,
        public CarbonImmutable $publishedAt,
    ) {}
}
