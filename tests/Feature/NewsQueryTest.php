<?php

namespace Tests\Feature;

use App\Models\NewsItem;
use App\Models\Stock;
use App\Models\User;
use App\Services\News\NewsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsQueryTest extends TestCase
{
    use RefreshDatabase;

    private NewsQuery $query;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15 07:00:00');
        $this->query = app(NewsQuery::class);
    }

    private function item(string $minutesAgo, array $attributes = [], Stock ...$stocks): NewsItem
    {
        $item = NewsItem::factory()->publishedAt(now()->subMinutes((int) $minutesAgo))->create($attributes);

        foreach ($stocks as $stock) {
            $item->stocks()->attach($stock, ['matched_on' => 'ticker']);
        }

        return $item;
    }

    public function test_news_6_latest_returns_newest_first_limited_with_tagged_stocks_loaded(): void
    {
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);
        $oldest = $this->item('300');
        $newest = $this->item('5', [], $bbca);
        $middle = $this->item('60');

        $items = $this->query->latest(2);

        $this->assertSame([$newest->id, $middle->id], $items->pluck('id')->all());
        $this->assertTrue($items->first()->relationLoaded('stocks'));
        $this->assertSame(['BBCA'], $items->first()->stocks->pluck('ticker')->all());
        $this->assertSame($oldest->id, $this->query->latest(10)->last()->id);
    }

    public function test_news_6_latest_puts_recent_watchlist_stock_items_first_then_the_rest_newest_first(): void
    {
        $user = User::factory()->create();
        $watched = Stock::factory()->create();
        $other = Stock::factory()->create();
        $user->watchlistStocks()->attach($watched);

        $freshOther = $this->item('1', [], $other);
        $watchedOlder = $this->item('600', [], $watched);
        $watchedOldest = $this->item('900', [], $watched);
        $untagged = $this->item('2');

        $this->assertSame(
            [$watchedOlder->id, $watchedOldest->id, $freshOther->id, $untagged->id],
            $this->query->latest(10, $user)->pluck('id')->all(),
        );
        $this->assertSame([$freshOther->id, $untagged->id, $watchedOlder->id, $watchedOldest->id], $this->query->latest(10)->pluck('id')->all());
    }

    public function test_news_6_watchlist_priority_expires_after_the_configured_number_of_days(): void
    {
        $user = User::factory()->create();
        $watched = Stock::factory()->create();
        $user->watchlistStocks()->attach($watched);

        $stale = NewsItem::factory()->publishedAt(now()->subDays(30))->create();
        $stale->stocks()->attach($watched, ['matched_on' => 'ticker']);
        $fresh = $this->item('10');

        $this->assertSame([$fresh->id, $stale->id], $this->query->latest(10, $user)->pluck('id')->all());
    }

    public function test_news_6_another_users_watchlist_does_not_prioritize_items(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();
        $watched = Stock::factory()->create();
        $stranger->watchlistStocks()->attach($watched);

        $tagged = $this->item('600', [], $watched);
        $fresh = $this->item('1');

        $this->assertSame([$fresh->id, $tagged->id], $this->query->latest(10, $user)->pluck('id')->all());
    }

    public function test_news_4_for_stock_returns_only_items_tagged_with_that_stock_paginated_newest_first(): void
    {
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);
        $bbri = Stock::factory()->create(['ticker' => 'BBRI']);
        $this->item('30', [], $bbca);
        $b = $this->item('10', [], $bbca, $bbri);
        $this->item('5', [], $bbri);
        $this->item('1');

        $page = $this->query->forStock($bbca, 1);

        $this->assertSame(2, $page->total());
        $this->assertSame([$b->id], $page->pluck('id')->all());
        $this->assertSame(['BBCA', 'BBRI'], $page->first()->stocks->pluck('ticker')->all());
    }

    public function test_news_6_search_filters_by_source_ticker_watchlist_and_listing_events(): void
    {
        $user = User::factory()->create();
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);
        $tlkm = Stock::factory()->create(['ticker' => 'TLKM']);
        $user->watchlistStocks()->attach($bbca);

        $cnbcBbca = $this->item('10', ['source' => 'cnbc'], $bbca);
        $kontanBbca = $this->item('20', ['source' => 'kontan', 'is_listing_event' => true], $bbca);
        $kontanTlkm = $this->item('30', ['source' => 'kontan'], $tlkm);
        $cnbcListing = $this->item('40', ['source' => 'cnbc', 'is_listing_event' => true]);

        $ids = fn (array $filters): array => $this->query->search($filters, 20)->pluck('id')->all();

        $this->assertSame([$cnbcBbca->id, $kontanBbca->id, $kontanTlkm->id, $cnbcListing->id], $ids([]));
        $this->assertSame([$kontanBbca->id, $kontanTlkm->id], $ids(['source' => 'kontan']));
        $this->assertSame([$cnbcBbca->id, $kontanBbca->id], $ids(['ticker' => 'bbca']));
        $this->assertSame([$cnbcBbca->id, $kontanBbca->id], $ids(['watchlistOf' => $user]));
        $this->assertSame([$kontanBbca->id, $cnbcListing->id], $ids(['listingEventsOnly' => true]));
        $this->assertSame([$kontanBbca->id], $ids(['source' => 'kontan', 'ticker' => 'BBCA', 'watchlistOf' => $user, 'listingEventsOnly' => true]));
        $this->assertSame([], $ids(['source' => 'detik']));
        $this->assertSame([$cnbcBbca->id, $kontanBbca->id, $kontanTlkm->id, $cnbcListing->id], $ids(['source' => null, 'ticker' => '', 'listingEventsOnly' => false]));
    }

    public function test_news_6_search_paginates_and_eager_loads_stocks(): void
    {
        $stock = Stock::factory()->create();
        foreach (range(1, 5) as $i) {
            $this->item((string) $i, [], $stock);
        }

        $page = $this->query->search([], 2);

        $this->assertSame(5, $page->total());
        $this->assertCount(2, $page->items());
        $this->assertTrue($page->first()->relationLoaded('stocks'));
    }

    public function test_news_5_listing_events_returns_flagged_items_from_the_last_days_newest_first(): void
    {
        $recent = NewsItem::factory()->listingEvent()->publishedAt(now()->subDays(2))->create();
        $newer = NewsItem::factory()->listingEvent()->publishedAt(now()->subHour())->create();
        NewsItem::factory()->listingEvent()->publishedAt(now()->subDays(31))->create();
        NewsItem::factory()->publishedAt(now()->subHour())->create();

        $this->assertSame([$newer->id, $recent->id], $this->query->listingEvents()->pluck('id')->all());
        $this->assertSame([$newer->id], $this->query->listingEvents(1)->pluck('id')->all());
        $this->assertCount(3, $this->query->listingEvents(60));
    }
}
