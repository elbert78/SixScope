<?php

namespace Tests\Feature;

use App\Enums\DividendStatus;
use App\Models\CorporateEvent;
use App\Models\Portfolio;
use App\Models\PortfolioDividend;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\StockQuote;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MarketData\PriceHistoryService;
use App\Services\Portfolio\ExpectedDividendService;
use App\Services\Portfolio\PortfolioCalculator;
use App\Services\Portfolio\PortfolioService;
use App\Services\Portfolio\SellExceedsHoldingException;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use FakesMarketData, RefreshDatabase;

    private Portfolio $portfolio;

    private Stock $bbca;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 16:45:00', 'Asia/Jakarta'));
        $this->portfolio = Portfolio::factory()->create();
        $this->bbca = Stock::factory()->create(['ticker' => 'BBCA', 'price' => 10200, 'previous_close' => 10100]);
        StockQuote::factory()->create(['stock_id' => $this->bbca->id, 'price' => 10200, 'previous_close' => 10100, 'as_of' => now()]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function record(string $type, string $date, int $lots, int $price, array $data = []): Transaction
    {
        return app(PortfolioService::class)->recordTransaction($this->portfolio, [
            'stock_id' => $this->bbca->id, 'type' => $type, 'traded_on' => $date, 'lots' => $lots, 'price' => $price,
        ] + $data);
    }

    /**
     * 13.4 hand calculation. Fees: buy 0.15%, sell 0.25%; dividend tax 10%.
     *
     *  Buy  2 lots @ 9,000 on 2026-11-02: gross 200 x 9,000 = 1,800,000; fee 2,700; cost 1,802,700.
     *  Buy  3 lots @ 9,500 on 2026-11-10: gross 300 x 9,500 = 2,850,000; fee 4,275; cost 2,854,275.
     *       500 shares, total cost 4,656,975, Average Cost 9,313.95.
     *  Dividend Rp 100 ex 2026-11-20 (holding at the 11-19 close: 500): gross 50,000; tax 5,000; net 45,000.
     *  Sell 2 lots @ 10,000 on 2026-11-25: gross 2,000,000; fee 5,000; proceeds 1,995,000;
     *       cost of 200 shares 200 x 9,313.95 = 1,862,790; realized 132,210. Left: 300 shares, Average Cost 9,313.95.
     *  Cost basis 300 x 9,313.95 = 2,794,185. Price 10,200: market value 3,060,000; unrealized 265,815.
     *  Previous close 10,100: today's change 300 x 100 = 30,000.
     *  Total return = 265,815 + 132,210 + 45,000 = 443,025.
     */
    public function test_pf_4_totals_match_the_hand_calculation(): void
    {
        $this->record('buy', '2026-11-02', 2, 9000);
        $this->record('buy', '2026-11-10', 3, 9500);
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'date' => '2026-11-20', 'amount' => 100]);
        app(ExpectedDividendService::class)->syncAll();
        $this->record('sell', '2026-11-25', 2, 10000);

        $holding = app(PortfolioCalculator::class)->holdings($this->portfolio)->sole();

        $this->assertSame(300, $holding['shares']);
        $this->assertSame(3, $holding['lots']);
        $this->assertSame(9313.95, $holding['average_cost']);
        $this->assertSame(2794185.0, $holding['cost_basis']);
        $this->assertSame(3060000.0, $holding['market_value']);
        $this->assertSame(265815.0, $holding['unrealized']);
        $this->assertSame(132210.0, $holding['realized']);
        $this->assertSame(45000.0, $holding['dividends']);
        $this->assertSame(30000.0, $holding['today_change']);

        $totals = app(PortfolioCalculator::class)->totals($this->portfolio);
        $this->assertSame(3060000.0, $totals['market_value']);
        $this->assertSame(265815.0, $totals['unrealized']);
        $this->assertSame(132210.0, $totals['realized']);
        $this->assertSame(45000.0, $totals['dividends']);
        $this->assertSame(30000.0, $totals['today_change']);
        $this->assertSame(443025.0, $totals['total_return']);
        $this->assertSame(9.51, $totals['unrealized_percent']);
    }

    public function test_pf_4_buy_updates_average_cost_and_sell_leaves_it_unchanged(): void
    {
        $this->record('buy', '2026-11-02', 2, 9000);
        $this->record('sell', '2026-11-05', 1, 9800);

        $this->assertSame(9013.5, app(PortfolioCalculator::class)->holdings($this->portfolio)->sole()['average_cost']);

        $this->record('buy', '2026-11-06', 1, 9500);
        // (100 x 9,013.5 + 100 x 9,500 + 1,425) / 200 = 9,263.875
        $this->assertSame(9263.875, app(PortfolioCalculator::class)->holdings($this->portfolio)->sole()['average_cost']);
    }

    public function test_pf_2_fee_override_replaces_the_rate(): void
    {
        $this->record('buy', '2026-11-02', 1, 9000, ['fee' => 1000]);

        $this->assertSame(9010.0, app(PortfolioCalculator::class)->holdings($this->portfolio)->sole()['average_cost']);
    }

    public function test_pf_1_default_rates_and_per_portfolio_edit(): void
    {
        $service = app(PortfolioService::class);
        $portfolio = $service->create(User::factory()->create(), ['name' => 'Growth']);

        $this->assertEquals(0.15, $portfolio->fresh()->buy_fee_pct);
        $this->assertEquals(0.25, $portfolio->fresh()->sell_fee_pct);
        $this->assertEquals(10, $portfolio->fresh()->dividend_tax_pct);

        $service->update($portfolio, ['name' => 'Growth', 'buy_fee_pct' => 0.1]);

        $this->assertEquals(0.1, $portfolio->fresh()->buy_fee_pct);
    }

    public function test_pf_3_sell_larger_than_the_holding_is_rejected(): void
    {
        $this->record('buy', '2026-11-02', 2, 9000);

        try {
            $this->record('sell', '2026-11-05', 3, 9500);
            $this->fail('Expected a rejection.');
        } catch (SellExceedsHoldingException $e) {
            $this->assertSame(300, $e->requested);
            $this->assertSame(200, $e->available);
        }

        $this->assertSame(1, Transaction::count());
    }

    public function test_pf_3_sell_before_the_buy_date_is_rejected(): void
    {
        $this->record('buy', '2026-11-10', 2, 9000);

        $this->expectException(SellExceedsHoldingException::class);
        $this->record('sell', '2026-11-05', 1, 9500);
    }

    public function test_pf_3_back_dated_sell_that_breaks_a_later_state_is_rejected(): void
    {
        $this->record('buy', '2026-11-02', 2, 9000);
        $this->record('buy', '2026-11-10', 2, 9000);
        $this->record('sell', '2026-11-12', 3, 9500);

        // Selling 2 lots on 11-05 would leave 0 before the 11-12 sale of 3 lots can be covered by the 11-10 buy... 0+2 lots < 3.
        $this->expectException(SellExceedsHoldingException::class);
        $this->record('sell', '2026-11-05', 2, 9500);
    }

    public function test_pf_3_deleting_a_buy_that_covers_a_sell_is_rejected(): void
    {
        $buy = $this->record('buy', '2026-11-02', 2, 9000);
        $this->record('sell', '2026-11-05', 1, 9500);

        $this->expectException(SellExceedsHoldingException::class);
        app(PortfolioService::class)->deleteTransaction($buy);
    }

    public function test_pf_3_a_buy_on_the_same_day_covers_a_sell(): void
    {
        $this->record('buy', '2026-11-05', 1, 9000);
        $this->record('sell', '2026-11-05', 1, 9500);

        $this->assertSame(0, app(PortfolioCalculator::class)->positions($this->portfolio)[$this->bbca->id]['shares']);
    }

    public function test_pf_2_validates_lots_and_price(): void
    {
        $this->expectException(ValidationException::class);
        $this->record('buy', '2026-11-02', 0, 9000);
    }

    public function test_pf_5_creates_an_expected_dividend_for_shares_held_the_day_before_the_ex_date(): void
    {
        $this->record('buy', '2026-11-18', 2, 9000);
        // Bought on the ex-date itself: not entitled.
        $this->record('buy', '2026-11-20', 5, 9000);
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'date' => '2026-11-20', 'amount' => 120.5]);

        $this->assertSame(1, app(ExpectedDividendService::class)->syncAll());

        $row = PortfolioDividend::sole();
        $this->assertSame(200, $row->shares);
        $this->assertSame('2026-11-20', $row->ex_date->toDateString());
        $this->assertSame('24100.00', $row->gross);
        $this->assertSame('2410.00', $row->tax);
        $this->assertSame('21690.00', $row->net);
        $this->assertSame(DividendStatus::Expected, $row->status);
    }

    public function test_pf_5_previous_trading_day_skips_the_weekend(): void
    {
        // Ex-date Monday 2026-11-16: the day before is Friday 11-13.
        $this->record('buy', '2026-11-13', 1, 9000);
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'date' => '2026-11-16', 'amount' => 100]);

        app(ExpectedDividendService::class)->syncAll();

        $this->assertSame(100, PortfolioDividend::sole()->shares);
    }

    public function test_pf_5_tax_uses_the_portfolio_rate_and_no_holding_creates_nothing(): void
    {
        $this->portfolio->update(['dividend_tax_pct' => 15]);
        $other = Portfolio::factory()->create();
        $this->record('buy', '2026-11-02', 1, 9000);
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'date' => '2026-11-20', 'amount' => 100]);

        app(ExpectedDividendService::class)->syncAll();

        $row = PortfolioDividend::sole();
        $this->assertSame($this->portfolio->id, $row->portfolio_id);
        $this->assertSame('1500.00', $row->tax);
        $this->assertSame('8500.00', $row->net);
        $this->assertSame(0, $other->dividends()->count());
    }

    public function test_pf_5_is_not_duplicated_and_edited_or_deleted_rows_are_preserved(): void
    {
        $this->record('buy', '2026-11-02', 1, 9000);
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'date' => '2026-11-20', 'amount' => 100]);
        $service = app(ExpectedDividendService::class);

        $service->syncAll();
        $this->assertSame(0, $service->syncAll());
        $this->assertSame(1, PortfolioDividend::count());

        $row = PortfolioDividend::sole();
        app(PortfolioService::class)->updateDividend($row, ['amount_per_share' => 90]);
        $this->assertSame(DividendStatus::Edited, $row->fresh()->status);
        $this->assertSame('9000.00', $row->fresh()->gross);
        $this->assertSame('900.00', $row->fresh()->tax);

        $this->record('buy', '2026-11-10', 1, 9000); // back-dated: reconcile must leave the edited row alone
        $service->syncAll();
        $this->assertSame(100, $row->fresh()->shares);
        $this->assertSame('90.000000', $row->fresh()->amount_per_share);

        app(PortfolioService::class)->deleteDividend($row);
        $service->syncAll();
        $this->assertSame(0, PortfolioDividend::count());
        $this->assertSame(1, PortfolioDividend::withTrashed()->count());
    }

    public function test_pf_5_back_dated_transaction_creates_and_refreshes_expected_dividends(): void
    {
        $this->record('buy', '2026-11-25', 1, 9000);
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'date' => '2026-11-20', 'amount' => 100]);
        app(ExpectedDividendService::class)->syncAll();
        $this->assertSame(0, PortfolioDividend::count());

        $this->record('buy', '2026-11-02', 2, 9000);
        $this->assertSame(200, PortfolioDividend::sole()->shares);

        $this->record('buy', '2026-11-10', 1, 9000);
        $this->assertSame(300, PortfolioDividend::sole()->shares);
    }

    public function test_pf_5_dividends_fetched_with_the_daily_bars_create_the_expected_rows(): void
    {
        config(['stockdata.live_refresh' => true, 'stockdata.yahoo.throttle_ms' => 0]);
        $this->fakeYahoo();
        $this->record('buy', '2026-11-02', 1, 9000);

        app(PriceHistoryService::class)->ensureDaily($this->bbca);

        // The chart fixture carries a Rp 210 dividend with ex-date 2026-12-10.
        $row = PortfolioDividend::sole();
        $this->assertSame('2026-12-10', $row->ex_date->toDateString());
        $this->assertSame(100, $row->shares);
    }

    public function test_pf_5_opening_the_page_records_dividends_whose_ex_date_has_passed(): void
    {
        $this->record('buy', '2026-11-02', 1, 9000);
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'date' => '2026-12-10', 'amount' => 100]);

        $this->assertSame(0, PortfolioDividend::count());

        app(ExpectedDividendService::class)->syncForUser($this->portfolio->user);

        $this->assertSame(1, PortfolioDividend::count());
    }

    public function test_pf_6_value_series_uses_daily_closes_and_the_shares_held_each_day(): void
    {
        $this->record('buy', '2026-11-03', 2, 9000);
        $this->record('sell', '2026-11-05', 1, 9500);
        foreach (['2026-11-02' => 8900, '2026-11-03' => 9000, '2026-11-04' => 9100, '2026-11-05' => 9300, '2026-11-06' => 9400] as $date => $close) {
            StockPrice::factory()->create(['stock_id' => $this->bbca->id, 'date' => $date, 'close' => $close]);
        }

        $series = app(PortfolioCalculator::class)->valueSeries($this->portfolio, CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-30'));

        $this->assertSame([
            ['date' => '2026-11-03', 'value' => 1800000.0],
            ['date' => '2026-11-04', 'value' => 1820000.0],
            ['date' => '2026-11-05', 'value' => 930000.0],
            ['date' => '2026-11-06', 'value' => 940000.0],
        ], $series);
    }

    public function test_pf_4_totals_across_all_portfolios_of_a_user(): void
    {
        $user = $this->portfolio->user;
        $second = Portfolio::factory()->for($user)->create();
        $this->record('buy', '2026-11-02', 1, 9000);
        app(PortfolioService::class)->recordTransaction($second, ['stock_id' => $this->bbca->id, 'type' => 'buy', 'traded_on' => '2026-11-02', 'lots' => 2, 'price' => 9000]);

        $totals = app(PortfolioCalculator::class)->totalsForUser($user);

        $this->assertSame(3 * 100 * 10200.0, $totals['market_value']);
        $this->assertSame(30000.0, $totals['today_change']);
    }
}
