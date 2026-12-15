<?php

namespace App\Services\News;

use App\Services\StockData\ResilientRequest;
use Illuminate\Support\Facades\Http;

class RssNewsFeedSource implements NewsFeedSource
{
    public function __construct(
        private readonly ResilientRequest $resilient,
        private readonly FeedParser $parser,
    ) {}

    public function fetch(NewsFeed $feed): array
    {
        $response = $this->resilient->send(
            fn () => Http::timeout((int) config('news.timeout', 15))
                ->withUserAgent((string) config('news.user_agent'))
                ->accept('application/rss+xml, application/atom+xml, application/xml, text/xml, */*')
                ->get($feed->url),
            $feed->name,
            backoffSeconds: (array) config('news.backoff_seconds', [60]),
        );

        return $this->parser->parse($response->body(), $feed);
    }
}
