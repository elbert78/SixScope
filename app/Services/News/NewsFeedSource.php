<?php

namespace App\Services\News;

use App\Services\StockData\StockDataUnavailableException;

/**
 * Reads the entries of one news feed. Bound in the container so another source can replace RSS later.
 */
interface NewsFeedSource
{
    /**
     * @return list<FeedEntry>
     *
     * @throws StockDataUnavailableException when the feed cannot be fetched or parsed
     */
    public function fetch(NewsFeed $feed): array;
}
