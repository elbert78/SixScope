<?php

namespace Tests\Feature;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Events\NewsItemTagged;
use App\Models\NewsItem;
use App\Models\Stock;
use App\Models\SyncRun;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesNews;
use Tests\TestCase;

class NewsSyncTest extends TestCase
{
    use FakesNews, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpNews();
    }

    public function test_news_1_sync_polls_all_five_feeds_and_stores_deduplicated_items(): void
    {
        $this->fakeFeeds();

        $this->artisan('news:sync')->assertSuccessful();

        Http::assertSentCount(5);
        $this->assertSame(25, NewsItem::count());
        $this->assertEqualsCanonicalizing(['cnbc', 'kontan', 'idx', 'detik', 'antara'], NewsItem::distinct()->pluck('source')->all());

        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncJob::News, $run->job);
        $this->assertSame(SyncStatus::Succeeded, $run->status);
        $this->assertSame(25, $run->rows_changed);
        $this->assertNull($run->error);
    }

    public function test_news_2_stored_items_have_source_headline_short_snippet_url_and_publish_time_only(): void
    {
        $this->fakeFeeds();

        $this->artisan('news:sync')->assertSuccessful();

        $item = NewsItem::where('source', 'cnbc')->where('headline', 'like', 'Emiten Haji Isam%')->firstOrFail();
        $this->assertLessThanOrEqual(300, mb_strlen($item->snippet));
        $this->assertStringStartsWith('PACK rencanakan', $item->snippet);
        $this->assertSame('2026-12-15 06:10:23', $item->published_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(array_keys(NewsItem::first()->getAttributes()), [
            'id', 'source', 'headline', 'snippet', 'url', 'url_hash', 'published_at', 'is_listing_event', 'created_at', 'updated_at',
        ]);
    }

    public function test_news_3_a_second_run_stores_nothing_new_and_urls_differing_only_by_utm_or_fragment_dedupe(): void
    {
        $this->fakeFeeds(['cnbc' => $this->newsFixture('rss-edge')]);

        $this->artisan('news:sync')->assertSuccessful();
        $countAfterFirst = NewsItem::count();

        $this->fakeFeeds(['cnbc' => str_replace('?utm_source=rss&amp;utm_medium=feed&amp;id=7#komentar', '?id=7&amp;utm_campaign=z', $this->newsFixture('rss-edge'))]);
        $this->artisan('news:sync')->assertSuccessful();

        $this->assertSame($countAfterFirst, NewsItem::count());
        $this->assertSame(0, SyncRun::latest('id')->first()->rows_changed);
        $this->assertSame('https://example.test/news/rupiah?id=7', NewsItem::where('headline', 'Rupiah menguat tipis')->value('url'));
    }

    public function test_news_3_the_same_url_in_two_feeds_is_stored_once(): void
    {
        $this->fakeFeeds([
            'cnbc' => $this->newsFixture('rss-edge'),
            'kontan' => $this->newsFixture('rss-edge'),
        ]);

        $this->artisan('news:sync')->assertSuccessful();

        $this->assertSame(4, NewsItem::whereIn('source', ['cnbc', 'kontan'])->count());
    }

    public function test_news_4_new_items_are_tagged_on_ingest_with_ticker_and_name_matches(): void
    {
        $pack = Stock::factory()->create(['ticker' => 'PACK', 'name' => 'Kemasan Prima Tbk']);
        $meds = Stock::factory()->create(['ticker' => 'MEDS', 'name' => 'Hetzer Medical Indonesia Tbk']);
        $ptpp = Stock::factory()->create(['ticker' => 'PTPP', 'name' => 'PT PP (Persero) Tbk']);
        $this->fakeFeeds();

        $this->artisan('news:sync')->assertSuccessful();

        $this->assertSame(['PACK'], NewsItem::where('headline', 'like', 'Emiten Haji Isam%')->firstOrFail()->stocks->pluck('ticker')->all());
        $meds = NewsItem::where('headline', 'like', 'Hetzer Medical%')->firstOrFail()->stocks->first();
        $this->assertSame('MEDS', $meds->ticker);
        $this->assertSame('ticker', $meds->pivot->matched_on);
        $this->assertSame(['PTPP'], NewsItem::where('headline', 'like', 'PTPP Garap%')->firstOrFail()->stocks->pluck('ticker')->all());
        $this->assertSame(0, NewsItem::where('headline', 'like', 'Rupiah%')->firstOrFail()->stocks->count());
        $this->assertSame($pack->id, $pack->newsItems()->firstOrFail()->stocks->first()->id);
    }

    public function test_news_5_listing_events_are_flagged_on_ingest(): void
    {
        $this->fakeFeeds();

        $this->artisan('news:sync')->assertSuccessful();

        $flagged = NewsItem::where('is_listing_event', true)->pluck('headline')->all();
        $this->assertCount(1, $flagged);
        $this->assertStringContainsString('Gembok Saham', $flagged[0]);
    }

    public function test_news_1_one_failing_feed_does_not_stop_the_others_and_is_logged_in_the_run(): void
    {
        $this->fakeFeeds([
            'kontan' => Http::response('forbidden', 403),
            'idx' => Http::response('<html>not a feed', 200),
            'detik' => Http::response('', 404),
        ]);

        $this->artisan('news:sync')->assertSuccessful();

        $this->assertSame(10, NewsItem::count());
        $this->assertEqualsCanonicalizing(['cnbc', 'antara'], NewsItem::distinct()->pluck('source')->all());

        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncStatus::Succeeded, $run->status);
        $this->assertSame(10, $run->rows_changed);
        $this->assertStringContainsString('Kontan Investasi responded with HTTP 403', $run->error);
        $this->assertStringContainsString('IDX Channel returned a feed that could not be parsed', $run->error);
        $this->assertStringContainsString('Detik Finance responded with HTTP 404', $run->error);
    }

    public function test_news_1_a_server_error_retries_once_after_one_minute_then_gives_up_on_that_feed(): void
    {
        $this->fakeFeeds(['kontan' => Http::response('boom', 503)]);

        $this->artisan('news:sync')->assertSuccessful();

        $this->assertSame([60.0], $this->sleeper->sleeps, 'One backoff only so a slow feed cannot block the cycle.');
        $this->assertSame(2, Http::recorded(fn ($request) => str_contains($request->url(), 'kontan'))->count());
        $this->assertSame(20, NewsItem::count());
        $this->assertStringContainsString('Gave up after 1 retries', SyncRun::firstOrFail()->error);
    }

    public function test_news_1_a_feed_that_recovers_on_the_retry_is_stored(): void
    {
        $this->fakeFeeds(['kontan' => Http::sequence()->push('busy', 429)->push($this->newsFixture('kontan'))]);

        $this->artisan('news:sync')->assertSuccessful();

        $this->assertSame(25, NewsItem::count());
        $this->assertNull(SyncRun::firstOrFail()->error);
    }

    public function test_news_1_when_every_feed_fails_the_run_is_failed_and_the_command_exits_with_failure(): void
    {
        $old = NewsItem::factory()->create();
        Http::fake(['*' => Http::response('down', 404)]);

        $this->artisan('news:sync')->assertFailed();

        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncStatus::Failed, $run->status);
        $this->assertStringContainsString('Every news feed failed', $run->error);
        $this->assertStringContainsString('CNBC Indonesia Market', $run->error);
        $this->assertTrue($old->fresh() !== null, 'Stored news is kept.');
    }

    public function test_news_7_items_older_than_90_days_are_pruned_with_their_tags(): void
    {
        $stock = Stock::factory()->create();
        $old = NewsItem::factory()->publishedAt(now()->subDays(91))->create();
        $edge = NewsItem::factory()->publishedAt(now()->subDays(89))->create();
        $old->stocks()->attach($stock, ['matched_on' => 'ticker']);
        $this->fakeFeeds();

        $this->artisan('news:sync')->assertSuccessful();

        $this->assertNull($old->fresh());
        $this->assertNotNull($edge->fresh());
        $this->assertDatabaseMissing('news_item_stock', ['news_item_id' => $old->id]);
    }

    public function test_news_7_feed_entries_older_than_the_retention_period_are_not_ingested(): void
    {
        $this->fakeFeeds(['cnbc' => str_replace('Tue, 15 Dec 2026 13:10:23 +0700', 'Tue, 15 Sep 2026 13:10:23 +0700', $this->newsFixture('cnbc'))]);

        $this->artisan('news:sync')->assertSuccessful();

        $this->assertSame(24, NewsItem::count());
    }

    public function test_news_4_the_news_item_tagged_event_fires_only_for_new_tagged_items(): void
    {
        $meds = Stock::factory()->create(['ticker' => 'MEDS', 'name' => 'Hetzer Medical Indonesia Tbk']);
        Stock::factory()->create(['ticker' => 'PACK', 'name' => 'Kemasan Prima Tbk']);
        $this->fakeFeeds();
        EventFacade::fake([NewsItemTagged::class]);

        $this->artisan('news:sync')->assertSuccessful();

        EventFacade::assertDispatchedTimes(NewsItemTagged::class, 2);
        EventFacade::assertDispatched(NewsItemTagged::class, fn (NewsItemTagged $event) => $event->stockIds === [$meds->id]
            && str_starts_with($event->newsItem->headline, 'Hetzer Medical'));

        EventFacade::fake([NewsItemTagged::class]);
        $this->artisan('news:sync')->assertSuccessful();

        EventFacade::assertNotDispatched(NewsItemTagged::class);
    }

    public function test_news_1_the_schedule_runs_news_sync_every_15_minutes_all_day_without_overlap(): void
    {
        Artisan::all();
        $this->app->forgetInstance(Schedule::class);
        Facade::clearResolvedInstance(Schedule::class);
        require base_path('routes/console.php');

        $events = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event) => str_ends_with($event->command, 'artisan news:sync') || str_ends_with($event->command, "artisan' news:sync"));

        $this->assertCount(1, $events);
        $event = $events->first();
        $this->assertSame('*/15 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);

        foreach (['2026-12-13 03:15:00', '2026-12-15 23:45:00', '2026-12-25 12:30:00'] as $moment) {
            $this->travelTo($moment);
            $this->assertTrue($event->isDue($this->app) && $event->filtersPass($this->app), $moment);
        }
    }
}
