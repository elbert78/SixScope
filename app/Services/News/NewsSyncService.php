<?php

namespace App\Services\News;

use App\Events\NewsItemTagged;
use App\Models\NewsItem;
use App\Models\SyncRun;
use App\Services\StockData\StockDataUnavailableException;
use Illuminate\Support\Facades\DB;

/**
 * Polls every feed, stores new News Items with their tags and prunes old ones (NEWS-1 to NEWS-5, NEWS-7).
 * A feed that fails is noted in the run's error text and skipped; the run fails only when every feed fails.
 */
class NewsSyncService
{
    public function __construct(
        private readonly NewsFeedSource $source,
        private readonly NewsTagger $tagger,
        private readonly ListingEventDetector $listingEvents,
    ) {}

    /**
     * @throws StockDataUnavailableException when every feed failed (after storing nothing and still pruning)
     */
    public function sync(SyncRun $run): void
    {
        $feeds = NewsFeed::configured();
        $failures = [];

        foreach ($feeds as $feed) {
            try {
                $entries = $this->source->fetch($feed);
            } catch (StockDataUnavailableException $e) {
                $failures[] = $e->getMessage();

                continue;
            }

            $run->increment('rows_changed', $this->store($feed, $entries));
        }

        $this->prune();

        if ($failures !== []) {
            $run->error = implode(' ', $failures);
        }

        if ($feeds !== [] && count($failures) === count($feeds)) {
            throw new StockDataUnavailableException('Every news feed failed. '.implode(' ', $failures));
        }
    }

    /**
     * Deletes News Items older than the retention period together with their tags (NEWS-7).
     */
    public function prune(): int
    {
        $cutoff = now()->subDays((int) config('news.retention_days', 90));

        return NewsItem::query()->where('published_at', '<', $cutoff)->delete();
    }

    /**
     * @param  list<FeedEntry>  $entries
     * @return int number of new items stored
     */
    private function store(NewsFeed $feed, array $entries): int
    {
        $prepared = [];
        $cutoff = now()->subDays((int) config('news.retention_days', 90));

        foreach ($entries as $entry) {
            // Older than the retention period: it would be pruned and re-ingested on every run.
            if ($entry->publishedAt->lessThan($cutoff)) {
                continue;
            }

            $url = UrlNormalizer::normalize($entry->url);
            $prepared[UrlNormalizer::hash($url)] ??= [$entry, $url];
        }

        $existing = NewsItem::query()->whereIn('url_hash', array_keys($prepared))->pluck('url_hash')->all();
        $created = 0;

        foreach (array_diff_key($prepared, array_flip($existing)) as $hash => [$entry, $url]) {
            $matches = $this->tagger->tag($entry->headline, $entry->snippet);

            $item = DB::transaction(function () use ($feed, $entry, $url, $hash, $matches): NewsItem {
                $item = NewsItem::create([
                    'source' => $feed->key,
                    'headline' => $entry->headline,
                    'snippet' => $entry->snippet,
                    'url' => $url,
                    'url_hash' => $hash,
                    'published_at' => $entry->publishedAt->setTimezone((string) config('app.timezone')),
                    'is_listing_event' => $this->listingEvents->matches($entry->headline),
                ]);

                $item->stocks()->attach(array_map(fn ($type) => ['matched_on' => $type->value], $matches));

                return $item;
            });

            $created++;

            if ($matches !== []) {
                NewsItemTagged::dispatch($item, array_keys($matches));
            }
        }

        return $created;
    }
}
