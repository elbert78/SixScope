<?php

namespace Tests\Feature;

use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\IntradayPoint;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockQuote;
use App\Models\SyncRun;
use App\Models\TradingDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class QuoteSyncTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMarketData();
    }

    public function test_data_6_quotes_are_batched_50_per_request(): void
    {
        $this->fakeYahoo();

        foreach (range(0, 119) as $i) {
            Stock::factory()->create(['ticker' => sprintf('ST%03d', $i)]);
        }

        $this->artisan('quotes:sync')->assertSuccessful();

        // 120 stocks + 2 indices = 122 symbols = 50 + 50 + 22.
        $sizes = Http::recorded(fn (Request $request) => str_contains($request->url(), '/v7/finance/quote'))
            ->map(fn (array $pair) => count(explode(',', $pair[0]->data()['symbols'] ?? '')))
            ->values()->all();

        $this->assertSame([50, 50, 22], $sizes);
        $this->assertSame(122, SyncRun::first()->rows_changed);
        $this->assertSame(1, $this->requestCount('getcrumb'));
    }

    public function test_src_1_yahoo_requests_send_a_browser_user_agent_cookie_and_crumb(): void
    {
        $this->fakeYahoo();
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('quotes:sync')->assertSuccessful();

        Http::assertSent(function (Request $request) {
            if (! str_contains($request->url(), '/v7/finance/quote')) {
                return false;
            }

            return str_contains($request->header('User-Agent')[0], 'Mozilla/5.0')
                && $request->header('Cookie')[0] === 'A3=d=test'
                && ($request->data()['crumb'] ?? null) === 'crumb123';
        });

        // Yahoo sets no session cookie when the cookie request asks for JSON (checked 2026-12-15).
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'fc.yahoo.com')
            && ! str_contains($request->header('Accept')[0] ?? '', 'application/json'));
    }

    public function test_src_1_waits_at_least_the_throttle_between_requests(): void
    {
        $this->fakeYahoo();
        config(['stockdata.yahoo.throttle_ms' => 1000]);
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('quotes:sync')->assertSuccessful();

        $this->assertNotEmpty($this->sleeper->sleeps);
        $this->assertGreaterThan(0.9, min($this->sleeper->sleeps));
        $this->assertLessThanOrEqual(1.0, max($this->sleeper->sleeps));
    }

    public function test_src_2_as_of_is_the_yahoo_regular_market_time_not_the_sync_time(): void
    {
        $this->fakeYahoo();
        $stock = Stock::factory()->create(['ticker' => 'BBCA', 'price' => 1, 'previous_close' => 1, 'data_date' => '2026-01-01', 'as_of' => null]);

        $this->artisan('quotes:sync')->assertSuccessful();

        $stock->refresh();
        $quote = StockQuote::where('stock_id', $stock->id)->firstOrFail();

        // regularMarketTime 1797321600 = 2026-12-15 08:00 UTC = 15:00 WIB; the sync ran at 16:45 WIB.
        $this->assertSame('2026-12-15 08:00:00', $quote->as_of->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-15 08:00:00', $stock->as_of->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-15', $stock->data_date->toDateString());
        $this->assertEquals(9875, $stock->price);
        $this->assertEquals(9800, $stock->previous_close);
        $this->assertEquals(1_200_000_000_000_000, $stock->market_cap);
        $this->assertEquals(9875 * 12345600, $quote->value);
        $this->assertSame(12345600, $quote->volume);
        $this->assertEquals(9975, $quote->high);
        $this->assertEqualsWithDelta(0.77, $stock->price_change_percent, 0.01);
    }

    public function test_data_6_indices_are_updated(): void
    {
        $this->fakeYahoo();
        Stock::factory()->create(['ticker' => 'BBRI']);

        $this->artisan('quotes:sync')->assertSuccessful();

        $ihsg = MarketIndex::where('symbol', '^JKSE')->firstOrFail();
        $this->assertEquals(7123.45, $ihsg->value);
        $this->assertEquals(7100.1, $ihsg->previous_close);
        $this->assertSame('2026-12-15 08:00:00', $ihsg->as_of->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(2, MarketIndex::count());
    }

    public function test_data_6_inactive_stocks_are_not_refreshed(): void
    {
        $this->fakeYahoo();
        Stock::factory()->inactive()->create(['ticker' => 'TLKM', 'price' => 111]);
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('quotes:sync')->assertSuccessful();

        $this->assertEquals(111, Stock::where('ticker', 'TLKM')->first()->price);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'TLKM.JK'));
    }

    public function test_data_15_each_sync_stores_one_intraday_point_per_stock_and_index(): void
    {
        $this->fakeYahoo();
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('quotes:sync')->assertSuccessful();

        $this->assertSame(1, IntradayPoint::whereNotNull('stock_id')->count());
        $this->assertSame(2, IntradayPoint::whereNotNull('market_index_id')->count());
        $point = IntradayPoint::whereNotNull('stock_id')->first();
        $this->assertEquals(9875, $point->price);
        $this->assertSame(12345600, $point->volume);

        // Same As Of again (market closed): no duplicate point.
        $this->artisan('quotes:sync')->assertSuccessful();
        $this->assertSame(3, IntradayPoint::count());
    }

    public function test_data_12_http_429_keeps_old_data_backs_off_and_records_a_failed_run(): void
    {
        $this->fakeYahooFailing(429);
        $stock = Stock::factory()->create(['ticker' => 'BBCA', 'price' => 9000, 'previous_close' => 8900]);

        $this->artisan('quotes:sync')->assertFailed();

        $this->assertSame([60.0, 300.0, 900.0], $this->sleeper->sleeps);
        $this->assertEquals(9000, $stock->fresh()->price);
        $this->assertSame(0, StockQuote::count());

        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncJob::Quotes, $run->job);
        $this->assertSame(SyncStatus::Failed, $run->status);
        $this->assertStringContainsString('429', $run->error);
        $this->assertNotNull($run->finished_at);
    }

    public function test_data_12_a_retry_after_backoff_succeeds(): void
    {
        $quote = $this->yahooFixture('quote');
        Http::fake([
            'fc.yahoo.com*' => Http::response('', 404, ['Set-Cookie' => 'A3=d=test']),
            'query1.finance.yahoo.com/v1/test/getcrumb*' => Http::response('crumb123'),
            'query1.finance.yahoo.com/v7/finance/quote*' => Http::sequence()->push('', 429)->push($quote),
        ]);
        Stock::factory()->create(['ticker' => 'BBCA', 'price' => 1]);

        $this->artisan('quotes:sync')->assertSuccessful();

        $this->assertSame([60.0], $this->sleeper->sleeps);
        $this->assertEquals(9875, Stock::where('ticker', 'BBCA')->first()->price);
        $this->assertSame(SyncStatus::Succeeded, SyncRun::first()->status);
    }

    public function test_data_12_a_later_batch_failing_keeps_the_batches_already_stored(): void
    {
        $quote = $this->yahooFixture('quote');
        Http::fake([
            'fc.yahoo.com*' => Http::response('', 404, ['Set-Cookie' => 'A3=d=test']),
            'query1.finance.yahoo.com/v1/test/getcrumb*' => Http::response('crumb123'),
            'query1.finance.yahoo.com/v7/finance/quote*' => Http::sequence()->push($quote)->whenEmpty(Http::response('', 503)),
        ]);
        config(['stockdata.yahoo.quote_batch_size' => 1]);
        Stock::factory()->create(['ticker' => 'BBCA', 'price' => 1]);
        Stock::factory()->create(['ticker' => 'TLKM', 'price' => 2]);

        $this->artisan('quotes:sync')->assertFailed();

        $this->assertEquals(9875, Stock::where('ticker', 'BBCA')->first()->price);
        $this->assertEquals(2, Stock::where('ticker', 'TLKM')->first()->price);
        $this->assertSame(SyncStatus::Failed, SyncRun::first()->status);
        $this->assertSame(1, SyncRun::first()->rows_changed);
    }

    public function test_data_6_skips_non_trading_days_but_records_a_skipped_run(): void
    {
        $this->fakeYahoo();
        TradingDay::factory()->create(['date' => '2026-12-15', 'reason' => 'Test holiday']);
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('quotes:sync')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(SyncStatus::Skipped, SyncRun::first()->status);

        $this->artisan('quotes:sync --force')->assertSuccessful();
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/v7/finance/quote'));
    }

    public function test_data_6_ticker_option_syncs_only_those_stocks_and_skips_indices(): void
    {
        $this->fakeYahoo();
        Stock::factory()->create(['ticker' => 'BBCA']);
        Stock::factory()->create(['ticker' => 'TLKM', 'price' => 2]);

        $this->artisan('quotes:sync --ticker=bbca')->assertSuccessful();

        $this->assertEquals(2, Stock::where('ticker', 'TLKM')->first()->price);
        $this->assertSame(0, MarketIndex::count());
        $this->assertSame(1, SyncRun::first()->rows_changed);
    }
}
