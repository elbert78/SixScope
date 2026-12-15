<?php

namespace App\Events;

use App\Models\NewsItem;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dispatched once for each newly ingested News Item that was tagged with at least one Stock.
 * Phase 4 News alerts listen to it. It is not dispatched by news:retag or for items that already existed.
 */
class NewsItemTagged
{
    use Dispatchable, SerializesModels;

    /**
     * @param  list<int>  $stockIds  ids of the Stocks the item was tagged with
     */
    public function __construct(
        public readonly NewsItem $newsItem,
        public readonly array $stockIds,
    ) {}
}
