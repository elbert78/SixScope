<?php

namespace App\Services\News;

/**
 * One configured RSS feed (NEWS-1).
 */
final readonly class NewsFeed
{
    public function __construct(
        public string $key,
        public string $name,
        public string $url,
    ) {}

    /**
     * @return list<NewsFeed>
     */
    public static function configured(): array
    {
        $feeds = [];

        foreach ((array) config('news.feeds', []) as $key => $feed) {
            $feeds[] = new self((string) $key, (string) $feed['name'], (string) $feed['url']);
        }

        return $feeds;
    }
}
