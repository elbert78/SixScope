<?php

namespace Tests\Feature;

use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\FinancialStatement;
use App\Models\RatioSnapshot;
use App\Models\Stock;
use App\Models\StockOwnership;
use App\Models\StockRatio;
use App\Services\MarketData\StockFundamentalsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesFundamentals;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class StockFundamentalsServiceTest extends TestCase
{
    use FakesFundamentals, FakesMarketData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMarketData('2026-12-15 19:05:00');
        config(['stockdata.live_refresh' => true]);
    }

    private function ensure(Stock $stock): bool
    {
        return app(StockFundamentalsService::class)->ensureFresh($stock);
    }

    private function bbca(array $attributes = []): Stock
    {
        return Stock::factory()->create($attributes + ['ticker' => 'BBCA', 'sector' => null, 'industry' => null]);
    }

    public function test_stk_3_net_income_cagr_uses_the_latest_four_fiscal_years(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $stock = $this->bbca();

        $this->ensure($stock);

        // 4.0e13 (2022) to 5.9e13 (2025): the TTM point and the null entry are ignored.
        $this->assertEqualsWithDelta(((5.9 / 4.0) ** (1 / 3) - 1) * 100, $stock->refresh()->ratios->net_income_cagr_3y, 0.001);
    }

    public function test_stk_3_net_income_cagr_is_missing_with_fewer_than_four_annual_points(): void
    {
        $timeseries = $this->yahooFixture('timeseries-bbca');
        array_splice($timeseries['timeseries']['result'][0]['annualNetIncome'], 1, 1);
        $this->fakeYahooFundamentals($timeseries);
        $stock = $stock = $this->bbca();

        $this->ensure($stock);

        $this->assertNull($stock->refresh()->ratios->net_income_cagr_3y);
    }

    public function test_stk_7_statements_are_stored_and_upserted_without_duplicates(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $stock = $this->bbca();

        $this->ensure($stock);
        $count = FinancialStatement::count();
        $this->travelTo(now()->addHours(25));
        $this->ensure($stock);

        $this->assertSame($count, FinancialStatement::count());

        $item = fn (string $statement, string $period, string $line) => FinancialStatement::where(['stock_id' => $stock->id, 'statement' => $statement, 'period' => $period, 'line_item' => $line]);

        $this->assertSame(4, $item('income', 'quarterly', 'total_revenue')->count());
        $this->assertSame(4, $item('balance', 'quarterly', 'total_equity')->count());
        $this->assertSame(4, $item('cashflow', 'quarterly', 'operating_cash_flow')->count());
        $this->assertNull($item('income', 'quarterly', 'gross_profit')->first(), 'empty {} fields are skipped');
        $this->assertSame(['2022-12-31', '2023-12-31', '2024-12-31', '2025-12-31'], $item('income', 'annual', 'net_income')->orderBy('period_end')->get()->map(fn ($row) => $row->period_end->toDateString())->all());
        $this->assertEquals(5.9e13, $item('income', 'annual', 'net_income')->where('period_end', '2025-12-31')->value('value'));
        $this->assertEquals(1.4e15, $item('balance', 'annual', 'total_assets')->where('period_end', '2025-12-31')->value('value'));
        // The timeseries value wins over the quoteSummary one for the same quarter.
        $this->assertEquals(16e12, $item('income', 'quarterly', 'net_income')->where('period_end', '2026-09-30')->value('value'));
        $this->assertSame('2026-09-30', FinancialStatement::where('line_item', 'total_revenue')->max('period_end'));
    }

    public function test_stk_8_ownership_is_stored_as_percent(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $stock = $this->bbca();

        $this->ensure($stock);

        $ownership = StockOwnership::where('stock_id', $stock->id)->firstOrFail();
        $this->assertEquals(54.76, $ownership->insiders_pct);
        $this->assertEquals(22.34, $ownership->institutions_pct);
        $this->assertEquals(49.38, $ownership->institutions_float_pct);
        $this->assertSame(214, $ownership->institutions_count);
    }

    public function test_data_8_stores_the_next_earnings_and_ex_dividend_dates(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $stock = $this->bbca();

        $this->ensure($stock);

        $earnings = CorporateEvent::where(['stock_id' => $stock->id, 'type' => CorporateEventType::Earnings->value])->get();
        $this->assertCount(1, $earnings);
        $this->assertSame('2027-01-27', $earnings->first()->date->toDateString());

        $dividend = CorporateEvent::where(['stock_id' => $stock->id, 'type' => CorporateEventType::Dividend->value])->get();
        $this->assertCount(1, $dividend);
        $this->assertSame('2027-03-12', $dividend->first()->date->toDateString());
        $this->assertNull($dividend->first()->amount);
    }

    public function test_data_8_a_dividend_already_recorded_by_the_daily_sync_is_not_duplicated(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'date' => '2027-03-12', 'amount' => 215]);

        $this->ensure($stock);
        $this->travelTo(now()->addHours(25));
        $this->ensure($stock);

        $events = CorporateEvent::where(['stock_id' => $stock->id, 'type' => CorporateEventType::Dividend->value])->get();
        $this->assertCount(1, $events);
        $this->assertEquals(215, $events->first()->amount);
    }

    public function test_data_8_a_moved_earnings_date_replaces_the_old_guess(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => CorporateEventType::Earnings, 'date' => '2027-01-20', 'amount' => null]);
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'type' => CorporateEventType::Earnings, 'date' => '2026-10-20', 'amount' => null]);

        $this->ensure($stock);

        $dates = CorporateEvent::where(['stock_id' => $stock->id, 'type' => CorporateEventType::Earnings->value])->orderBy('date')->get()->map(fn ($event) => $event->date->toDateString())->all();
        $this->assertSame(['2026-10-20', '2027-01-27'], $dates, 'past earnings stay, the stale upcoming one is replaced');
    }

    public function test_data_5_only_the_description_comes_from_yahoo_and_snapshot_owned_columns_are_untouched(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca(['sector' => 'Finance', 'industry' => 'Major Banks', 'market_cap' => 99]);

        $this->ensure($stock);

        $stock->refresh();
        $this->assertSame('Finance', $stock->sector);
        $this->assertSame('Major Banks', $stock->industry);
        $this->assertEquals(99, $stock->market_cap);
        $this->assertStringContainsString('Bank Central Asia', $stock->description);
        $this->assertNull($stock->ratios->pe, 'the market snapshot owns the other ratios');
        $this->assertSame(0, RatioSnapshot::count());
    }

    public function test_stk_4_is_bank_matches_tradingview_bank_industries_only(): void
    {
        $this->assertTrue(Stock::factory()->make(['industry' => 'Major Banks'])->isBank());
        $this->assertTrue(Stock::factory()->make(['industry' => 'Regional Banks'])->isBank());
        $this->assertFalse(Stock::factory()->make(['industry' => 'Investment Banks/Brokers'])->isBank());
        $this->assertFalse(Stock::factory()->make(['industry' => 'Coal'])->isBank());
        $this->assertFalse(Stock::factory()->make(['industry' => null])->isBank());
    }

    public function test_data_8_one_stock_costs_a_crumb_a_summary_and_a_timeseries_request(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->assertTrue($this->ensure($stock));

        $this->assertSame(1, $this->requestCount('/v10/finance/quoteSummary/'));
        $this->assertSame(1, $this->requestCount('/fundamentals-timeseries/'));
        $this->assertSame(1, $this->requestCount('getcrumb'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'quoteSummary/BBCA.JK') && str_contains($request->url(), 'crumb=crumb123')
            && str_contains($request->url(), 'modules=') && str_contains($request->url(), 'majorHoldersBreakdown'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'finance/timeseries/BBCA.JK') && ! str_contains($request->url(), 'crumb=')
            && str_contains($request->url(), 'annualNetIncome') && str_contains($request->url(), 'period1='));
    }

    public function test_data_8_fresh_fundamentals_are_not_fetched_again_until_they_are_a_day_old(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->assertTrue($this->ensure($stock));
        $this->assertFalse($this->ensure($stock));
        $this->travelTo(now()->addHours(23));
        $this->assertFalse($this->ensure($stock));
        $this->assertSame(1, $this->requestCount('/v10/finance/quoteSummary/'));

        $this->travelTo(now()->addHours(2));
        $this->assertTrue($this->ensure($stock));
        $this->assertSame(2, $this->requestCount('/v10/finance/quoteSummary/'));
    }

    public function test_data_8_nothing_is_fetched_when_live_refresh_is_off(): void
    {
        config(['stockdata.live_refresh' => false]);
        $stock = $this->bbca();

        $this->assertFalse($this->ensure($stock));

        Http::assertNothingSent();
    }

    public function test_data_8_a_stock_yahoo_does_not_know_stores_nothing_and_does_not_throw(): void
    {
        $this->fakeYahooFundamentals();
        $stock = Stock::factory()->create(['ticker' => 'NOPE']);

        $this->ensure($stock);

        $this->assertSame(0, StockRatio::count());
        $this->assertSame(0, StockOwnership::count());
    }

    public function test_data_8_http_429_keeps_the_old_data_without_waiting_or_throwing(): void
    {
        $this->fakeYahooFailing(429);
        $stock = $this->bbca();
        StockRatio::factory()->create(['stock_id' => $stock->id, 'pe' => 7.7, 'as_of' => now()->subDay()]);
        FinancialStatement::factory()->create(['stock_id' => $stock->id]);
        $snapshots = RatioSnapshot::count();
        $statements = FinancialStatement::count();

        $this->ensure($stock);

        $this->assertSame([], $this->sleeper->sleeps, 'a web request never sleeps through a backoff');
        $this->assertEquals(7.7, $stock->refresh()->ratios->pe);
        $this->assertSame($statements, FinancialStatement::count());
        $this->assertSame($snapshots, RatioSnapshot::count());
        $this->assertNull(StockOwnership::where('stock_id', $stock->id)->first());
    }

    public function test_data_8_a_failed_fetch_is_not_retried_for_a_while(): void
    {
        $this->fakeYahooFailing(429);
        $stock = $this->bbca();

        $this->assertTrue($this->ensure($stock));
        $sent = Http::recorded()->count();
        $this->assertFalse($this->ensure($stock));
        $this->assertSame($sent, Http::recorded()->count());

        $this->travelTo(now()->addHour());
        $this->replaceHttpFake([]);
        $this->fakeYahooFundamentals();
        $this->assertTrue($this->ensure($stock));
        $this->assertNotNull(StockOwnership::where('stock_id', $stock->id)->first());
    }
}
