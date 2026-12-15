<?php

namespace Tests\Feature;

use App\Enums\CorporateEventType;
use App\Enums\SyncJob;
use App\Enums\SyncStatus;
use App\Models\CorporateEvent;
use App\Models\FinancialStatement;
use App\Models\RatioSnapshot;
use App\Models\Stock;
use App\Models\StockOwnership;
use App\Models\StockRatio;
use App\Models\SyncRun;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesFundamentals;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class FundamentalsSyncTest extends TestCase
{
    use FakesFundamentals, FakesMarketData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMarketData('2026-12-15 19:05:00');
    }

    private function bbca(array $attributes = []): Stock
    {
        return Stock::factory()->create($attributes + ['ticker' => 'BBCA', 'sector' => null, 'industry' => null]);
    }

    public function test_data_8_maps_bbca_ratios_from_raw_values_fractions_become_percent(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $ratios = StockRatio::where('stock_id', $stock->id)->firstOrFail();
        $this->assertEquals(12.2, $ratios->pe);
        $this->assertEquals(3.1, $ratios->pbv);
        $this->assertEquals(6.1, $ratios->ps);
        $this->assertEquals(743.0, $ratios->eps);
        $this->assertEquals(2924.0, $ratios->bvps);
        $this->assertEquals(215.0, $ratios->dps);
        $this->assertEquals(21.0, $ratios->roe);
        $this->assertEquals(3.4, $ratios->roa);
        $this->assertEquals(62.0, $ratios->operating_margin);
        $this->assertEquals(49.0, $ratios->net_margin);
        $this->assertEquals(8.0, $ratios->revenue_growth);
        $this->assertEquals(6.0, $ratios->earnings_growth);
        $this->assertEquals(2.37, $ratios->dividend_yield);
        $this->assertEquals(55.0, $ratios->payout_ratio);
        $this->assertSame('2026-12-10', $ratios->last_ex_dividend_date->toDateString());
        $this->assertEquals(10250.0, $ratios->week52_high);
        $this->assertSame(91000000, $ratios->avg_volume_3m);
        $this->assertEquals(0.82, $ratios->beta);
        $this->assertEquals(1.2328e11, $ratios->shares_outstanding);
        $this->assertEquals(5.1e10, $ratios->float_shares);
        $this->assertEquals(9065.0, $ratios->price);
        $this->assertEquals(3.5e13, $ratios->total_debt);
        $this->assertNotNull($ratios->as_of);
    }

    public function test_stk_4_a_bank_has_no_der_current_ratio_or_ev_ebitda_and_is_detected(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $ratios = $stock->refresh()->ratios;
        $this->assertNull($ratios->der);
        $this->assertNull($ratios->current_ratio);
        $this->assertNull($ratios->ev_ebitda);
        $this->assertSame('Banks - Regional', $stock->industry);
        $this->assertTrue($stock->isBank());
    }

    public function test_stk_4_is_bank_matches_yahoo_bank_industries_only(): void
    {
        $this->assertTrue(Stock::factory()->make(['industry' => 'Banks - Regional'])->isBank());
        $this->assertTrue(Stock::factory()->make(['industry' => 'Banks - Diversified'])->isBank());
        $this->assertFalse(Stock::factory()->make(['industry' => 'Coal'])->isBank());
        $this->assertFalse(Stock::factory()->make(['industry' => null])->isBank());
    }

    public function test_stk_3_a_loss_maker_has_missing_pe_earnings_yield_and_earnings_growth(): void
    {
        $this->fakeYahooFundamentals();
        $stock = Stock::factory()->create(['ticker' => 'GOTO']);

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $ratios = $stock->refresh()->ratios;
        $this->assertNull($ratios->pe, 'P/E of a loss-maker is Missing, never negative');
        $this->assertEquals(-3.5, $ratios->eps);
        $this->assertNull($ratios->earnings_yield);
        $this->assertNull($ratios->earnings_growth);
        $this->assertNull($ratios->net_income_cagr_3y, 'negative net income has no CAGR');
        $this->assertNull($ratios->last_ex_dividend_date);
        $this->assertSame(0.0, $ratios->dividend_yield, 'no dividend is 0%, not Missing');
        $this->assertEquals(0.453, $ratios->der, 'Yahoo debtToEquity 45.3 is stored as the ratio 0.453');
        $this->assertEquals(2.3, $ratios->current_ratio);
        $this->assertEquals(-5.0, $ratios->roe);
        $this->assertFalse($stock->isBank());
        $this->assertSame(0, CorporateEvent::where('type', CorporateEventType::Dividend)->count());
    }

    public function test_stk_3_a_pe_of_zero_or_below_is_missing_even_when_yahoo_reports_one(): void
    {
        $summary = $this->yahooFixture('quote-summary-bbca');
        $summary['quoteSummary']['result'][0]['summaryDetail']['trailingPE'] = ['raw' => -4.2, 'fmt' => '-4.20'];
        Http::fake([
            'fc.yahoo.com*' => Http::response('', 404, ['Set-Cookie' => 'A3=d=test']),
            '*getcrumb*' => Http::response('crumb123'),
            '*quoteSummary*' => Http::response($summary),
            '*fundamentals-timeseries*' => Http::response($this->yahooFixture('timeseries-bbca')),
        ]);
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $this->assertNull($stock->refresh()->ratios->pe);
    }

    public function test_stk_3_earnings_yield_is_eps_over_price_in_percent(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $this->assertEqualsWithDelta(743 / 9065 * 100, $stock->refresh()->ratios->earnings_yield, 0.001);
    }

    public function test_stk_3_net_income_cagr_uses_the_latest_four_fiscal_years(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();

        // 4.0e13 (2022) to 5.9e13 (2025): the TTM point and the null entry are ignored.
        $this->assertEqualsWithDelta(((5.9 / 4.0) ** (1 / 3) - 1) * 100, $stock->refresh()->ratios->net_income_cagr_3y, 0.001);
    }

    public function test_stk_3_net_income_cagr_is_missing_with_fewer_than_four_annual_points(): void
    {
        $timeseries = $this->yahooFixture('timeseries-bbca');
        array_splice($timeseries['timeseries']['result'][0]['annualNetIncome'], 1, 1);
        $this->fakeYahooFundamentals($timeseries);
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $this->assertNull($stock->refresh()->ratios->net_income_cagr_3y);
    }

    public function test_stk_7_statements_are_stored_and_upserted_without_duplicates(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();
        $count = FinancialStatement::count();
        $this->artisan('fundamentals:sync --force')->assertSuccessful();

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
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $ownership = StockOwnership::where('stock_id', $stock->id)->firstOrFail();
        $this->assertEquals(54.76, $ownership->insiders_pct);
        $this->assertEquals(22.34, $ownership->institutions_pct);
        $this->assertEquals(49.38, $ownership->institutions_float_pct);
        $this->assertSame(214, $ownership->institutions_count);
    }

    public function test_data_8_stores_the_next_earnings_and_ex_dividend_dates(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();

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

        $this->artisan('fundamentals:sync')->assertSuccessful();
        $this->artisan('fundamentals:sync --force')->assertSuccessful();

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

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $dates = CorporateEvent::where(['stock_id' => $stock->id, 'type' => CorporateEventType::Earnings->value])->orderBy('date')->get()->map(fn ($event) => $event->date->toDateString())->all();
        $this->assertSame(['2026-10-20', '2027-01-27'], $dates, 'past earnings stay, the stale upcoming one is replaced');
    }

    public function test_data_5_sector_and_industry_come_from_yahoo_and_legacy_columns_stay_current(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca(['sector' => 'Old sector', 'pe_ratio' => 99, 'pb_ratio' => 99, 'dividend_yield' => 99, 'revenue_growth' => 99]);

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $stock->refresh();
        $this->assertSame('Financial Services', $stock->sector);
        $this->assertSame('Banks - Regional', $stock->industry);
        $this->assertStringContainsString('Bank Central Asia', $stock->description);
        $this->assertEquals(12.2, $stock->pe_ratio);
        $this->assertEquals(3.1, $stock->pb_ratio);
        $this->assertEquals(2.37, $stock->dividend_yield);
        $this->assertEquals(8.0, $stock->revenue_growth);
        $this->assertEquals(1.117e15, $stock->market_cap);
    }

    public function test_stk_6_the_ratio_snapshot_is_written_once_per_trading_day_and_is_idempotent(): void
    {
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();
        $this->artisan('fundamentals:sync --force')->assertSuccessful();

        $snapshots = RatioSnapshot::where('stock_id', $stock->id)->get();
        $this->assertCount(1, $snapshots);
        $snapshot = $snapshots->first();
        $this->assertSame('2026-12-15', $snapshot->date->toDateString());
        $this->assertEquals(12.2, $snapshot->pe);
        $this->assertEquals(3.1, $snapshot->pbv);
        $this->assertEquals(6.1, $snapshot->ps);
        $this->assertEquals(21.0, $snapshot->roe);
        $this->assertEquals(2.37, $snapshot->dividend_yield);
        $this->assertNull($snapshot->ev_ebitda);
        $this->assertEquals(9065.0, $snapshot->price);
        $this->assertEquals(743.0, $snapshot->eps);
        $this->assertEquals(2924.0, $snapshot->bvps);
        $this->assertEqualsWithDelta(8.196, $snapshot->earnings_yield, 0.001);
    }

    public function test_stk_6_a_forced_run_on_a_non_trading_day_snapshots_the_previous_trading_day(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-19 19:05:00', 'Asia/Jakarta'));
        $this->fakeYahooFundamentals();
        $stock = $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();
        $this->assertSame(0, RatioSnapshot::count(), 'skipped without --force');
        $this->assertSame(SyncStatus::Skipped, SyncRun::firstOrFail()->status);

        $this->artisan('fundamentals:sync --force')->assertSuccessful();
        $this->assertSame('2026-12-18', RatioSnapshot::where('stock_id', $stock->id)->firstOrFail()->date->toDateString());
    }

    public function test_data_8_a_run_records_a_sync_run_and_uses_two_requests_per_stock(): void
    {
        $this->fakeYahooFundamentals();
        $this->bbca();
        Stock::factory()->create(['ticker' => 'GOTO']);

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncJob::Fundamentals, $run->job);
        $this->assertSame(SyncStatus::Succeeded, $run->status);
        $this->assertSame(2, $run->rows_changed);
        $this->assertSame(2, $this->requestCount('/v10/finance/quoteSummary/'));
        $this->assertSame(2, $this->requestCount('/fundamentals-timeseries/'));
        $this->assertSame(1, $this->requestCount('getcrumb'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'quoteSummary/BBCA.JK') && str_contains($request->url(), 'crumb=crumb123')
            && str_contains($request->url(), 'modules=') && str_contains($request->url(), 'majorHoldersBreakdown'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'finance/timeseries/BBCA.JK') && ! str_contains($request->url(), 'crumb=')
            && str_contains($request->url(), 'annualNetIncome') && str_contains($request->url(), 'period1='));
    }

    public function test_data_8_the_sync_resumes_and_skips_stocks_already_synced_today(): void
    {
        $this->fakeYahooFundamentals();
        $this->bbca();

        $this->artisan('fundamentals:sync')->assertSuccessful();
        $this->artisan('fundamentals:sync')->assertSuccessful();
        $this->assertSame(1, $this->requestCount('/v10/finance/quoteSummary/'));

        $this->artisan('fundamentals:sync --force')->assertSuccessful();
        $this->assertSame(2, $this->requestCount('/v10/finance/quoteSummary/'));

        $this->travelTo(CarbonImmutable::parse('2026-12-16 19:05:00', 'Asia/Jakarta'));
        $this->artisan('fundamentals:sync')->assertSuccessful();
        $this->assertSame(3, $this->requestCount('/v10/finance/quoteSummary/'), 'a new day syncs again');
        $this->assertSame(2, RatioSnapshot::count());
    }

    public function test_data_8_only_the_requested_tickers_and_only_active_stocks_are_synced(): void
    {
        $this->fakeYahooFundamentals();
        $this->bbca();
        Stock::factory()->create(['ticker' => 'GOTO']);
        Stock::factory()->inactive()->create(['ticker' => 'TLKM']);

        $this->artisan('fundamentals:sync --ticker=goto')->assertSuccessful();
        $this->assertSame(1, StockRatio::count());
        $this->assertSame('GOTO', Stock::find(StockRatio::first()->stock_id)->ticker);

        $this->artisan('fundamentals:sync')->assertSuccessful();
        $this->assertSame(2, StockRatio::count(), 'the inactive stock is not synced');
    }

    public function test_data_8_a_stock_yahoo_does_not_know_is_skipped_not_a_failed_run(): void
    {
        $this->fakeYahooFundamentals();
        $this->bbca();
        Stock::factory()->create(['ticker' => 'NOPE']);

        $this->artisan('fundamentals:sync')->assertSuccessful();

        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncStatus::Succeeded, $run->status);
        $this->assertSame(1, $run->rows_changed);
        $this->assertSame(1, StockRatio::count());
    }

    public function test_data_8_http_429_backs_off_then_fails_the_run_and_keeps_old_data(): void
    {
        $this->fakeYahooFailing(429);
        $stock = $this->bbca();
        StockRatio::factory()->create(['stock_id' => $stock->id, 'pe' => 7.7, 'as_of' => now()->subDay()]);
        $snapshots = RatioSnapshot::count();

        $this->artisan('fundamentals:sync')->assertFailed();

        $this->assertSame([60.0, 300.0, 900.0], $this->sleeper->sleeps);
        $run = SyncRun::firstOrFail();
        $this->assertSame(SyncStatus::Failed, $run->status);
        $this->assertNotNull($run->error);
        $this->assertEquals(7.7, $stock->refresh()->ratios->pe);
        $this->assertSame($snapshots, RatioSnapshot::count());
    }

    public function test_data_8_a_failure_midway_keeps_the_stocks_already_synced(): void
    {
        $first = Stock::factory()->create(['ticker' => 'ST001']);
        $second = Stock::factory()->create(['ticker' => 'ST002']);
        Http::fake(['*quoteSummary/ST002.JK*' => Http::response('Too Many Requests', 429)]);
        $this->fakeYahooFundamentals();

        $this->artisan('fundamentals:sync')->assertFailed();

        $this->assertNotNull($first->refresh()->ratios);
        $this->assertNull($second->refresh()->ratios);
        $this->assertSame(SyncStatus::Failed, SyncRun::firstOrFail()->status);
        $this->assertSame(1, SyncRun::firstOrFail()->rows_changed);
    }
}
