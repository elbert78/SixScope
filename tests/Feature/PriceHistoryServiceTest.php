<?php

namespace Tests\Feature;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\IndexPrice;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Services\MarketData\PriceHistoryService;
use App\Services\StockData\Yahoo\YahooClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class PriceHistoryServiceTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    private PriceHistoryService $history;

    protected function setUp(): void
    {
        parent::setUp();

        // Tuesday 2026-12-15, 16:45 WIB: today's bar is complete.
        $this->setUpMarketData();
        config(['stockdata.live_refresh' => true]);
        $this->history = app(PriceHistoryService::class);
    }

    private function bbca(): Stock
    {
        return Stock::factory()->create(['ticker' => 'BBCA']);
    }

    private function chartRequests(): int
    {
        return $this->requestCount('/v8/finance/chart/');
    }

    public function test_data_7_an_empty_stock_gets_five_years_of_daily_bars_and_events(): void
    {
        $this->fakeYahoo();
        $stock = $this->bbca();

        $this->assertTrue($this->history->ensureDaily($stock));

        $this->assertSame(['2026-12-09', '2026-12-10', '2026-12-11', '2026-12-14', '2026-12-15'], StockPrice::orderBy('date')->get()->map(fn ($bar) => $bar->date->toDateString())->all());
        $this->assertEquals(9065, $stock->prices()->where('date', '2026-12-15')->value('close'));
        $dividend = CorporateEvent::where('type', CorporateEventType::Dividend->value)->sole();
        $this->assertSame('2026-12-10', $dividend->date->toDateString());
        $this->assertEquals(210, $dividend->amount);
        $this->assertSame('2:1', CorporateEvent::where('type', CorporateEventType::Split->value)->sole()->ratio);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'BBCA.JK') && str_contains($request->url(), 'range=5y')
            && str_contains($request->url(), 'interval=1d') && str_contains($request->url(), 'events=div%2Csplit'));
    }

    public function test_data_7_a_small_range_covers_the_gap_and_existing_bars_are_updated_not_duplicated(): void
    {
        $this->fakeYahoo();
        $stock = $this->bbca();
        StockPrice::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-11', 'close' => 1]);

        $this->history->ensureDaily($stock);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'range=5d'));
        $this->assertSame(5, StockPrice::count());
        $this->assertNotEquals(1, $stock->prices()->where('date', '2026-12-11')->value('close'));
    }

    public function test_data_7_bars_up_to_the_latest_completed_trading_day_are_not_fetched(): void
    {
        $this->fakeYahoo();
        $stock = $this->bbca();
        StockPrice::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-15']);

        $this->assertFalse($this->history->ensureDaily($stock));

        $this->assertSame(0, $this->chartRequests());
    }

    public function test_data_7_during_a_session_today_is_not_completed_so_yesterday_is_enough_and_todays_bar_is_not_stored(): void
    {
        $this->travelTo(now()->setTimezone('Asia/Jakarta')->setTime(10, 30));
        $this->fakeYahoo();
        $stock = $this->bbca();
        StockPrice::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-14']);

        $this->assertFalse($this->history->ensureDaily($stock));

        $behind = Stock::factory()->create(['ticker' => 'TLKM']);
        StockPrice::factory()->create(['stock_id' => $behind->id, 'date' => '2026-12-11']);
        $this->assertTrue($this->history->ensureDaily($behind));

        $this->assertNull($behind->prices()->where('date', '2026-12-15')->first(), 'the unfinished bar of today is skipped');
        $this->assertNotNull($behind->prices()->where('date', '2026-12-14')->first());
    }

    public function test_data_7_a_checked_stock_is_not_fetched_again_until_the_marker_expires(): void
    {
        $this->fakeYahoo();
        $stock = $this->bbca();

        $this->history->ensureDaily($stock);
        $this->history->ensureDaily($stock);
        $this->assertSame(1, $this->chartRequests());

        // Yahoo had no newer bar, so the stored data is still behind, but the next check waits for the marker.
        $stock->prices()->where('date', '>', '2026-12-10')->delete();
        $this->history->ensureDaily($stock);
        $this->assertSame(1, $this->chartRequests());

        $this->travelTo(now()->addMinutes(11));
        $this->history->ensureDaily($stock);
        $this->assertSame(2, $this->chartRequests());
    }

    public function test_data_7_a_yahoo_failure_keeps_stored_bars_does_not_throw_and_is_not_retried_at_once(): void
    {
        $this->fakeYahooFailing(429);
        $stock = $this->bbca();
        StockPrice::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-10', 'close' => 9000]);

        $this->assertTrue($this->history->ensureDaily($stock));
        $this->assertFalse($this->history->ensureDaily($stock));

        $this->assertSame(1, $this->chartRequests());
        $this->assertSame([], $this->sleeper->sleeps, 'no backoff inside a web request');
        $this->assertSame(1, StockPrice::count());
        $this->assertEquals(9000, StockPrice::first()->close);
    }

    public function test_data_7_after_a_failure_yahoo_is_left_alone_for_every_stock_and_the_status_records_it(): void
    {
        $this->fakeYahooFailing(429);
        $client = app(YahooClient::class);

        $this->history->ensureDaily($this->bbca());
        $this->history->ensureDaily(Stock::factory()->create(['ticker' => 'TLKM']));

        $this->assertSame(1, $this->chartRequests(), 'the cooldown fails the second stock without a request');
        $status = $client->status();
        $this->assertNull($status['last_success_at']);
        $this->assertNotNull($status['last_error_at']);
        $this->assertStringContainsString('HTTP 429', $status['last_error']);

        $this->travelTo(now()->addMinutes(2));
        $this->replaceHttpFake([]);
        $this->fakeYahoo();
        $this->history->ensureDaily(Stock::factory()->create(['ticker' => 'BMRI']));
        $this->assertNotNull($client->status()['last_success_at']);
    }

    public function test_data_7_a_symbol_yahoo_does_not_know_is_left_alone(): void
    {
        $this->fakeYahoo();
        $stock = Stock::factory()->create(['ticker' => 'NOPE']);

        $this->history->ensureDaily($stock);

        $this->assertSame(0, StockPrice::count());
    }

    public function test_data_7_an_index_stores_index_prices_only(): void
    {
        $this->fakeYahoo();
        $index = MarketIndex::factory()->create(['symbol' => '^JKSE']);

        $this->history->ensureDaily($index);

        $this->assertSame(5, IndexPrice::where('market_index_id', $index->id)->count());
        $this->assertSame(0, CorporateEvent::count());
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '%5EJKSE'));
    }

    public function test_data_7_nothing_is_fetched_when_live_refresh_is_off(): void
    {
        config(['stockdata.live_refresh' => false]);

        $stock = $this->bbca();

        $this->assertFalse($this->history->ensureDaily($stock));
        $this->assertNull($this->history->intraday($stock));

        Http::assertNothingSent();
    }

    public function test_data_7_ensure_many_makes_at_most_the_configured_number_of_yahoo_calls(): void
    {
        config(['stockdata.history.max_fetches_per_request' => 2]);
        $this->fakeYahoo();
        $stocks = collect(['AAAA', 'BBBB', 'CCCC', 'DDDD'])->map(fn ($ticker) => Stock::factory()->create(['ticker' => $ticker]));

        $this->history->ensureMany($stocks);

        $this->assertSame(2, $this->chartRequests());
    }

    public function test_data_15_the_intraday_series_comes_from_five_minute_bars_and_is_cached_for_two_minutes(): void
    {
        $this->fakeYahooCharts(['BBCA.JK' => ['2026-12-15 09:00' => 9000.0, '2026-12-15 09:05' => 9010.5]]);
        $stock = $this->bbca();

        $series = $this->history->intraday($stock);

        $this->assertSame([9000.0, 9010.5], array_values($series->points));
        $this->assertSame(1, $this->chartRequests());
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'interval=5m') && str_contains($request->url(), 'range=5d'));

        $this->history->intraday($stock);
        $this->travelTo(now()->addSeconds(100));
        $this->history->intraday($stock);
        $this->assertSame(1, $this->chartRequests());

        $this->travelTo(now()->addSeconds(30));
        $this->history->intraday($stock);
        $this->assertSame(2, $this->chartRequests());
    }

    public function test_data_15_null_bars_are_skipped(): void
    {
        $this->replaceHttpFake(['query1.finance.yahoo.com/*' => Http::response(['chart' => ['result' => [[
            'meta' => ['gmtoffset' => 25200],
            'timestamp' => [1797300000, 1797300300, 1797300600],
            'indicators' => ['quote' => [['close' => [9000, null, 9020]]]],
        ]]]])]);

        $series = $this->history->intraday($this->bbca());

        $this->assertSame([1797300000 => 9000.0, 1797300600 => 9020.0], $series->points);
    }

    public function test_data_15_when_yahoo_fails_the_last_series_is_returned_and_with_none_the_result_is_null(): void
    {
        $this->fakeYahooFailing(429);
        $stock = $this->bbca();

        $this->assertNull($this->history->intraday($stock));

        $this->travelTo(now()->addMinutes(5));
        $this->replaceHttpFake([]);
        $this->fakeYahooCharts(['BBCA.JK' => ['2026-12-15 09:00' => 9000.0]]);
        $this->history->intraday($stock);

        $this->travelTo(now()->addHour());
        $this->fakeYahooFailing(503);

        $this->assertSame([9000.0], array_values($this->history->intraday($stock)->points));
    }

    public function test_data_15_intraday_points_are_no_longer_stored(): void
    {
        $this->assertFalse(Schema::hasTable('intraday_points'));
        $this->assertFalse(class_exists('App\\Models\\IntradayPoint'));
        $this->assertNull(config('stockdata.intraday_retention_days'));
    }
}
