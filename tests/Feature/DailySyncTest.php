<?php

namespace Tests\Feature;

use App\Enums\CorporateEventType;
use App\Enums\SyncStatus;
use App\Models\CorporateEvent;
use App\Models\IndexPrice;
use App\Models\IntradayPoint;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\SyncRun;
use App\Models\TradingDay;
use App\Services\MarketData\TradingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class DailySyncTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMarketData();
    }

    public function test_data_7_stores_the_ohlcv_bar_of_every_stock_and_index(): void
    {
        $this->fakeYahoo();
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('prices:sync-daily')->assertSuccessful();

        $bar = StockPrice::where('stock_id', $bbca->id)->where('date', '2026-12-15')->firstOrFail();
        $this->assertEquals(9040, $bar->open);
        $this->assertEquals(9100, $bar->high);
        $this->assertEquals(8990, $bar->low);
        $this->assertEquals(9065, $bar->close);
        $this->assertSame(1004000, $bar->volume);
        $this->assertSame(5, $bbca->prices()->count());

        $this->assertSame(2, MarketIndex::count());
        $this->assertSame(10, IndexPrice::count());
        $this->assertEquals(7065, IndexPrice::whereHas('marketIndex', fn ($q) => $q->where('symbol', '^JKSE'))->where('date', '2026-12-15')->first()->close);

        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncStatus::Succeeded, $run->status);
        $this->assertSame(15, $run->rows_changed);
    }

    public function test_data_7_records_dividend_and_split_events_without_duplicates(): void
    {
        $this->fakeYahoo();
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('prices:sync-daily --ticker=BBCA')->assertSuccessful();
        // Remove the bars so a second run fetches again.
        StockPrice::query()->delete();
        $this->artisan('prices:sync-daily --ticker=BBCA')->assertSuccessful();

        $this->assertSame(2, CorporateEvent::count());
        $dividend = CorporateEvent::where('type', CorporateEventType::Dividend)->firstOrFail();
        $this->assertSame('2026-12-10', $dividend->date->toDateString());
        $this->assertEquals(210, $dividend->amount);
        $split = CorporateEvent::where('type', CorporateEventType::Split)->firstOrFail();
        $this->assertSame('2026-12-11', $split->date->toDateString());
        $this->assertSame('2:1', $split->ratio);
        $this->assertSame($bbca->id, $split->stock_id);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'events=div%2Csplit') || str_contains($request->url(), 'events=div,split'));
    }

    public function test_data_7_backfills_five_years_for_a_stock_with_no_bars_and_keeps_recent_stocks_short(): void
    {
        $this->fakeYahoo();
        Stock::factory()->create(['ticker' => 'BBCA']);
        $recent = Stock::factory()->create(['ticker' => 'TLKM']);
        StockPrice::factory()->create(['stock_id' => $recent->id, 'date' => '2026-12-11']);

        $this->artisan('prices:sync-daily --ticker=BBCA --ticker=TLKM')->assertSuccessful();

        $ranges = Http::recorded(fn (Request $request) => str_contains($request->url(), '/v8/finance/chart/'))
            ->mapWithKeys(function (array $pair) {
                parse_str((string) parse_url($pair[0]->url(), PHP_URL_QUERY), $query);

                return [basename(parse_url($pair[0]->url(), PHP_URL_PATH)) => $query['range']];
            })->all();

        $this->assertSame(['BBCA.JK' => '5y', 'TLKM.JK' => '5d'], $ranges);
    }

    public function test_data_7_a_resumed_run_skips_stocks_that_are_already_up_to_date(): void
    {
        $this->fakeYahoo();
        $done = Stock::factory()->create(['ticker' => 'BBCA']);
        StockPrice::factory()->create(['stock_id' => $done->id, 'date' => '2026-12-15']);
        Stock::factory()->create(['ticker' => 'TLKM']);

        $this->artisan('prices:sync-daily --ticker=BBCA --ticker=TLKM')->assertSuccessful();

        $this->assertSame(1, $this->requestCount('/chart/TLKM.JK'));
        $this->assertSame(0, $this->requestCount('/chart/BBCA.JK'));
    }

    public function test_data_7_a_stock_yahoo_does_not_know_is_skipped_without_failing_the_run(): void
    {
        $this->fakeYahoo();
        Stock::factory()->create(['ticker' => 'NOPE']);
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('prices:sync-daily --ticker=NOPE --ticker=BBCA')->assertSuccessful();

        $this->assertSame(0, StockPrice::whereHas('stock', fn ($q) => $q->where('ticker', 'NOPE'))->count());
        $this->assertSame(5, StockPrice::count());
    }

    public function test_data_9_a_weekday_with_no_yahoo_bar_is_recorded_as_non_trading(): void
    {
        $this->fakeYahoo('chart-no-today');
        Stock::factory()->create(['ticker' => 'BBCA']);

        $calendar = app(TradingCalendar::class);
        $this->assertTrue($calendar->isTradingDay(CarbonImmutable::parse('2026-12-15')));

        $this->artisan('prices:sync-daily')->assertSuccessful();

        $this->assertFalse($calendar->isTradingDay(CarbonImmutable::parse('2026-12-15')));
        $this->assertSame('2026-12-15', TradingDay::firstOrFail()->date->toDateString());
        $this->assertFalse(TradingDay::first()->is_trading_day);
    }

    public function test_data_9_a_weekday_with_a_bar_stays_a_trading_day(): void
    {
        $this->fakeYahoo();
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('prices:sync-daily')->assertSuccessful();

        $this->assertSame(0, TradingDay::count());
    }

    public function test_data_9_no_bar_before_the_close_does_not_mark_the_day_non_trading(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 08:00:00', 'Asia/Jakarta'));
        $this->fakeYahoo('chart-no-today');
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('prices:sync-daily')->assertSuccessful();

        $this->assertSame(0, TradingDay::count());
    }

    public function test_data_15_intraday_points_older_than_five_trading_days_are_deleted(): void
    {
        $this->fakeYahoo();
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);

        // Trading Days up to Tue 12-15: 15, 14, 11, 10, 09. Anything before 12-09 00:00 WIB goes.
        $old = IntradayPoint::factory()->create(['stock_id' => $bbca->id, 'as_of' => '2026-12-08 08:00:00']);
        $boundary = IntradayPoint::factory()->create(['stock_id' => $bbca->id, 'as_of' => '2026-12-08 16:30:00']);
        $kept = IntradayPoint::factory()->create(['stock_id' => $bbca->id, 'as_of' => '2026-12-09 02:00:00']);
        $today = IntradayPoint::factory()->create(['stock_id' => $bbca->id, 'as_of' => '2026-12-15 08:00:00']);

        $this->artisan('prices:sync-daily --ticker=BBCA')->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelMissing($boundary);
        $this->assertModelExists($kept);
        $this->assertModelExists($today);
    }

    public function test_data_15_pruning_counts_trading_days_so_weekends_and_holidays_do_not_shorten_the_window(): void
    {
        $this->fakeYahoo();
        TradingDay::factory()->create(['date' => '2026-12-11', 'reason' => 'Test holiday']);
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);

        // Trading Days: 15, 14, 10, 09, 08. 12-07 is dropped, 12-08 kept.
        $dropped = IntradayPoint::factory()->create(['stock_id' => $bbca->id, 'as_of' => '2026-12-07 05:00:00']);
        $kept = IntradayPoint::factory()->create(['stock_id' => $bbca->id, 'as_of' => '2026-12-08 05:00:00']);

        $this->artisan('prices:sync-daily --ticker=BBCA')->assertSuccessful();

        $this->assertModelMissing($dropped);
        $this->assertModelExists($kept);
    }

    public function test_data_12_http_429_keeps_stored_bars_and_the_run_can_resume(): void
    {
        $this->fakeYahooFailing(429);
        $bbca = Stock::factory()->create(['ticker' => 'BBCA']);
        StockPrice::factory()->create(['stock_id' => $bbca->id, 'date' => '2026-12-10', 'close' => 1234]);

        $this->artisan('prices:sync-daily')->assertFailed();

        $this->assertSame([60.0, 300.0, 900.0], $this->sleeper->sleeps);
        $this->assertSame(1, StockPrice::count());
        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncStatus::Failed, $run->status);
        $this->assertStringContainsString('429', $run->error);

        Http::swap(new Factory);
        Http::preventStrayRequests();
        $this->fakeYahoo();
        $this->artisan('prices:sync-daily')->assertSuccessful();
        $this->assertSame(5, $bbca->prices()->count());
    }

    public function test_data_7_skips_non_trading_days(): void
    {
        $this->fakeYahoo();
        $this->travelTo(CarbonImmutable::parse('2026-12-19 16:45:00', 'Asia/Jakarta'));
        Stock::factory()->create(['ticker' => 'BBCA']);

        $this->artisan('prices:sync-daily')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(SyncStatus::Skipped, SyncRun::first()->status);
    }
}
