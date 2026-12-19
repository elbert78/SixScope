<?php

namespace Tests\Feature;

use App\Livewire\Compare;
use App\Livewire\StockShow;
use App\Models\FinancialStatement;
use App\Models\Portfolio;
use App\Models\Stock;
use App\Models\StockOwnership;
use App\Models\StockPrice;
use App\Models\StockRatio;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Portfolio\PortfolioCalculator;
use App\Services\Valuation\ValuationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakesFundamentals;
use Tests\Support\FakesMarketData;
use Tests\TestCase;

/**
 * The pages that read stock_prices or fundamentals top them up from Yahoo first, only for the stocks they show,
 * and a Yahoo failure never reaches the page.
 */
class OnRequestRefreshTest extends TestCase
{
    use FakesFundamentals, FakesMarketData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMarketData();
        config(['stockdata.live_refresh' => true]);
    }

    private function chartRequests(): int
    {
        return $this->requestCount('/v8/finance/chart/');
    }

    public function test_stk_1_opening_a_stock_page_fetches_its_daily_bars_and_fundamentals(): void
    {
        $this->fakeYahoo();
        $this->fakeYahooFundamentals();
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);

        Livewire::actingAs(User::factory()->create())->test(StockShow::class, ['stock' => $stock]);

        $this->assertSame(5, StockPrice::where('stock_id', $stock->id)->count());
        $this->assertNotNull(StockOwnership::where('stock_id', $stock->id)->first());
        $this->assertSame(1, $this->requestCount('/v10/finance/quoteSummary/'));
    }

    public function test_stk_1_a_yahoo_failure_still_opens_the_page_with_the_stored_data(): void
    {
        $this->fakeYahooFailing(429);
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);
        StockPrice::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-10', 'close' => 9000]);

        $this->actingAs(User::factory()->create())->get(route('stocks.show', $stock))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('stocks.show', ['stock' => $stock, 'tab' => 'financials']))->assertOk();

        $this->assertSame(1, StockPrice::count());
        $this->assertSame([], $this->sleeper->sleeps);
    }

    public function test_cmp_3_the_compare_chart_tops_up_only_the_selected_stocks(): void
    {
        $this->fakeYahoo();
        Stock::factory()->create(['ticker' => 'BBCA']);
        Stock::factory()->create(['ticker' => 'BBRI']);
        $other = Stock::factory()->create(['ticker' => 'TLKM']);

        Livewire::actingAs(User::factory()->create())->withQueryParams(['symbols' => 'BBCA,BBRI'])->test(Compare::class);

        $this->assertSame(2, $this->chartRequests());
        $this->assertSame(0, StockPrice::where('stock_id', $other->id)->count());
    }

    public function test_pf_6_the_value_series_tops_up_the_held_stocks(): void
    {
        $this->fakeYahoo();
        $portfolio = Portfolio::factory()->create();
        $held = Stock::factory()->create(['ticker' => 'BBCA']);
        $other = Stock::factory()->create(['ticker' => 'TLKM']);
        Transaction::factory()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $held->id, 'traded_on' => '2026-12-01']);

        $series = app(PortfolioCalculator::class)->valueSeries($portfolio, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-15'));

        $this->assertNotSame([], $series);
        $this->assertSame(1, $this->chartRequests());
        $this->assertSame(0, StockPrice::where('stock_id', $other->id)->count());
    }

    public function test_stk_5_the_valuation_history_tops_up_closes_when_it_has_statements(): void
    {
        $this->fakeYahoo();
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);
        StockRatio::factory()->create(['stock_id' => $stock->id, 'shares_outstanding' => 1000]);
        FinancialStatement::create(['stock_id' => $stock->id, 'statement' => 'income', 'period' => 'annual', 'period_end' => '2025-12-31', 'line_item' => 'net_income', 'value' => 100000]);

        app(ValuationService::class)->forStock($stock);

        $this->assertSame(1, $this->chartRequests());
        $this->assertSame(5, StockPrice::count());
    }
}
