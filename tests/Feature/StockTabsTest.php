<?php

namespace Tests\Feature;

use App\Livewire\PriceChart;
use App\Livewire\StockShow;
use App\Models\CorporateEvent;
use App\Models\FinancialStatement;
use App\Models\RatioSnapshot;
use App\Models\Stock;
use App\Models\StockOwnership;
use App\Models\StockQuote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StockTabsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00', 'Asia/Jakarta'));
        $this->actingAs(User::factory()->create());
    }

    private function bbca(array $stock = [], array $ratios = []): Stock
    {
        return Stock::factory()->withRatios($ratios)->create($stock + [
            'ticker' => 'BBCA', 'name' => 'Bank Central Asia Tbk', 'sector' => 'Financial Services', 'industry' => 'Banks - Regional',
        ]);
    }

    private function tab(Stock $stock, string $tab)
    {
        return Livewire::withQueryParams(['tab' => $tab])->test(StockShow::class, ['stock' => $stock]);
    }

    /** STK-2 */
    public function test_stk_2_the_tabs_are_listed_and_the_active_one_follows_the_url(): void
    {
        $stock = $this->bbca();

        $this->get(route('stocks.show', $stock))
            ->assertOk()
            ->assertSeeHtml('data-tab="overview"')
            ->assertSeeHtml('data-tab="valuation"')
            ->assertSeeHtml('data-tab="financials"')
            ->assertSeeHtml('data-tab="ownership"')
            ->assertSeeHtml('data-tab="dividends"')
            ->assertSeeHtml('data-tab="technical"')
            ->assertSeeHtml('data-tab-panel="overview"')
            ->assertSee('Technical analysis');

        $this->get(route('stocks.show', ['stock' => $stock, 'tab' => 'valuation']))->assertSeeHtml('data-tab-panel="valuation"');
        $this->get(route('stocks.show', ['stock' => $stock, 'tab' => 'nonsense']))->assertSeeHtml('data-tab-panel="overview"');
    }

    /** STK-2 */
    public function test_stk_2_switching_tabs_updates_the_state_and_ignores_unknown_tabs(): void
    {
        Livewire::test(StockShow::class, ['stock' => $this->bbca()])
            ->call('setTab', 'dividends')->assertSet('tab', 'dividends')->assertSeeHtml('data-tab-panel="dividends"')
            ->call('setTab', 'bogus')->assertSet('tab', 'dividends');
    }

    /** STK-2 */
    public function test_stk_2_the_overview_tab_renders_with_no_ratio_data_at_all(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'NEWC', 'industry' => 'Coal']);

        $this->tab($stock, 'overview')->assertOk()->assertSee('N/A')->assertSeeHtml('data-stat="pe"');
    }

    /** STK-3 */
    public function test_stk_3_the_key_stats_grid_is_grouped_and_formats_every_ratio(): void
    {
        $stock = $this->bbca(['market_cap' => 1_200_000_000_000_000], [
            'pe' => 24.5, 'pbv' => 4.25, 'roe' => 18.5, 'revenue_growth' => 8.5, 'dividend_yield' => 2.1,
            'eps' => 400.4, 'week52_high' => 10_500, 'avg_volume_3m' => 12_345_678, 'beta' => 0.93,
            'total_debt' => null, 'last_ex_dividend_date' => '2026-03-10',
        ]);
        StockQuote::factory()->create(['stock_id' => $stock->id, 'open' => 9800, 'high' => 9950, 'low' => 9775, 'volume' => 41_000_000, 'value' => 400_000_000_000]);

        $page = $this->tab($stock, 'overview');

        foreach (['valuation', 'per_share', 'profitability', 'growth', 'health', 'dividend', 'trading'] as $group) {
            $page->assertSeeHtml('data-stat-group="'.$group.'"');
        }

        $page->assertSee('24.50×')->assertSee('4.25×')->assertSee('18.50%')->assertSee('+8.50%')->assertSee('2.10%')
            ->assertSee('Rp 400')->assertSee('Rp 10,500')->assertSee('12,345,678')->assertSee('0.93')
            ->assertSee('10 Mar 2026')->assertSee('Rp 1,200.0T')
            ->assertSee('Rp 9,950')->assertSee('41,000,000')->assertSee('Rp 400.0B')
            ->assertSeeHtml('data-stat="net_income_cagr_3y"')->assertSeeHtml('data-stat="float_shares"');
    }

    /** STK-3 */
    public function test_stk_3_a_missing_ratio_shows_na_with_a_hint(): void
    {
        $page = $this->tab($this->bbca(ratios: ['pe' => null, 'roe' => 12.0]), 'overview');

        $page->assertSee('N/A')->assertSee('not available from the data provider');
    }

    /** STK-4 */
    public function test_stk_4_banks_show_na_for_banks_for_der_current_ratio_and_ev_ebitda(): void
    {
        $page = $this->tab($this->bbca(ratios: ['der' => 5.5, 'current_ratio' => 1.1, 'ev_ebitda' => 9.9]), 'overview');

        $page->assertSee('N/A for banks')->assertDontSee('5.50×')->assertDontSee('9.90×');
        $html = $page->html();
        $this->assertSame(3, substr_count($html, 'N/A for banks</span>'));
    }

    /** STK-4 */
    public function test_stk_4_non_banks_show_der_current_ratio_and_ev_ebitda(): void
    {
        $stock = Stock::factory()->withRatios(['der' => 0.55, 'current_ratio' => 1.7, 'ev_ebitda' => 6.25])->create(['industry' => 'Coal']);

        $this->tab($stock, 'overview')->assertSee('0.55×')->assertSee('1.70×')->assertSee('6.25×')->assertDontSee('N/A for banks');
    }

    /** STK-3, section 11 */
    public function test_pending_source_items_show_na_with_a_note(): void
    {
        $bank = $this->tab($this->bbca(), 'overview');
        $bank->assertSeeHtml('data-pending="revenue_cagr"')->assertSeeHtml('data-pending="bank_ratios"')->assertSee('Pending source');

        $coal = Stock::factory()->withRatios()->create(['industry' => 'Coal']);
        $this->tab($coal, 'overview')->assertSeeHtml('data-pending="revenue_cagr"')->assertDontSeeHtml('data-pending="bank_ratios"');
    }

    /** STK-2 */
    public function test_stk_2_the_overview_tab_has_the_price_chart_and_description(): void
    {
        $stock = $this->bbca(['description' => 'A big bank.']);

        $this->tab($stock, 'overview')->assertSeeLivewire(PriceChart::class)->assertSee('A big bank.');
        $this->tab($stock, 'valuation')->assertDontSeeLivewire(PriceChart::class);
    }

    /** STK-5 */
    public function test_stk_5_valuation_shows_value_peer_sentence_and_median_for_every_metric(): void
    {
        $stock = $this->bbca(ratios: ['pbv' => 1.2, 'pe' => 12.0, 'ps' => 3.0, 'roe' => 18.0, 'dividend_yield' => 3.0]);

        foreach ([0.8, 1.0, 1.5, 2.0, 3.0] as $peer) {
            Stock::factory()->withRatios(['pbv' => $peer, 'pe' => 10 + $peer * 2, 'ps' => 5 * $peer, 'roe' => 10 * $peer, 'dividend_yield' => $peer])
                ->create(['industry' => 'Banks - Regional']);
        }

        $page = $this->tab($stock, 'valuation');

        foreach (['pe', 'pbv', 'ps', 'roe', 'dividend_yield'] as $metric) {
            $page->assertSeeHtml('data-valuation="'.$metric.'"');
        }

        // 3 of the 5 peers have a higher PBV than 1.2 (1.5, 2.0, 3.0): "lower than 60% of Banks - Regional (5 stocks)".
        $page->assertSee('PBV 1.20×. Lower than 60% of Banks - Regional (5 stocks).')
            ->assertSee('Peer median: 1.50× (Banks - Regional)')
            // 3 of 5 peers have a lower ROE than 18 (8, 10, 15): "higher than 60%".
            ->assertSee('ROE 18.00%. Higher than 60% of Banks - Regional (5 stocks).')
            ->assertSee('Dividend Yield 3.00%. Higher than 80% of Banks - Regional (5 stocks).');
    }

    /** STK-5, STK-6 */
    public function test_stk_5_stk_6_the_history_band_shows_min_median_max_today_and_years_covered(): void
    {
        $stock = $this->bbca(ratios: ['pe' => 14.0, 'pbv' => 2.0]);
        $this->peSnapshots($stock, StockShow::MIN_BAND_OBSERVATIONS);

        $page = $this->tab($stock, 'valuation');

        $page->assertSeeHtml('data-band="pe"')->assertSeeHtml('data-band-median')->assertSeeHtml('data-band-current')
            ->assertSee('8.00×')->assertSee('20.00×')->assertSee('Covers 20 observations')->assertSeeHtml('data-history-years')
            ->assertDontSeeHtml('data-band-building');
        // PBV has no history: the band degrades to a message.
        $page->assertSee('Not enough history yet to draw a band.');
    }

    /** STK-6 */
    public function test_stk_6_a_history_below_the_minimum_shows_building_history_instead_of_a_band(): void
    {
        $stock = $this->bbca(ratios: ['pe' => 14.0]);
        $this->peSnapshots($stock, StockShow::MIN_BAND_OBSERVATIONS - 1);

        $this->tab($stock, 'valuation')
            ->assertSeeHtml('data-band-building')
            ->assertSee('Building history · 19 of 20 observations')
            ->assertSee('Covers 19 observations')
            ->assertSee('14.00×')
            ->assertDontSeeHtml('data-band-current')
            ->assertDontSeeHtml('data-band-median');
    }

    public function test_stk_6_the_first_observation_starts_history_without_drawing_a_band(): void
    {
        $stock = $this->bbca(ratios: ['pe' => 14.0]);
        $this->peSnapshots($stock, 1);

        $this->tab($stock, 'valuation')
            ->assertSee('Building history · 1 of 20 observations')
            ->assertDontSee('1 observations')
            ->assertDontSeeHtml('data-band-median');
    }

    /** Monthly P/E snapshots cycling 8, 10, 12 and 20, oldest first. */
    private function peSnapshots(Stock $stock, int $count): void
    {
        foreach (range(0, $count - 1) as $index) {
            RatioSnapshot::factory()->create(['stock_id' => $stock->id, 'date' => CarbonImmutable::parse('2026-12-15')->subMonths($count - $index)->toDateString(), 'pe' => [8.0, 10.0, 12.0, 20.0][$index % 4], 'pbv' => null, 'ps' => null, 'roe' => null, 'dividend_yield' => null]);
        }
    }

    /** STK-5 */
    public function test_stk_5_valuation_degrades_gracefully_without_peers_or_values(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'LONE', 'sector' => null, 'industry' => null]);

        $this->tab($stock, 'valuation')->assertOk()->assertSee('is not available for this stock.')->assertSee('Peer median: N/A');

        $withValue = Stock::factory()->withRatios(['pe' => 9.0])->create(['sector' => null, 'industry' => null]);
        $this->tab($withValue, 'valuation')->assertSee('No Peer Group to compare with yet.');
    }

    /** STK-7 */
    public function test_stk_7_financials_show_quarterly_and_annual_tables_with_na_gaps(): void
    {
        $stock = $this->bbca();
        $quarters = ['2026-09-30', '2026-06-30', '2026-03-31', '2025-12-31', '2025-09-30'];

        foreach ($quarters as $index => $date) {
            FinancialStatement::factory()->quarterly()->lineItem('income', 'total_revenue')->create(['stock_id' => $stock->id, 'period_end' => $date, 'value' => 10e12 + $index * 1e12]);
            FinancialStatement::factory()->quarterly()->lineItem('balance', 'total_assets')->create(['stock_id' => $stock->id, 'period_end' => $date, 'value' => 1_500e12]);
        }
        // Net income is missing for the latest quarter and an unknown item only exists once.
        FinancialStatement::factory()->quarterly()->lineItem('income', 'net_income')->create(['stock_id' => $stock->id, 'period_end' => '2026-06-30', 'value' => 5e12]);
        FinancialStatement::factory()->quarterly()->lineItem('income', 'weird_other_item')->create(['stock_id' => $stock->id, 'period_end' => '2026-09-30', 'value' => 1e9]);
        FinancialStatement::factory()->lineItem('cashflow', 'operating_cash_flow')->quarterly()->create(['stock_id' => $stock->id, 'period_end' => '2026-09-30', 'value' => 7e12]);

        foreach (['2026-12-31', '2025-12-31', '2024-12-31', '2023-12-31', '2022-12-31'] as $index => $date) {
            FinancialStatement::factory()->lineItem('income', 'net_income')->create(['stock_id' => $stock->id, 'period_end' => $date, 'value' => (50 - $index) * 1e12]);
            FinancialStatement::factory()->lineItem('balance', 'total_assets')->create(['stock_id' => $stock->id, 'period_end' => $date, 'value' => 1_400e12]);
        }

        $page = $this->tab($stock, 'financials');

        $page->assertSeeHtml('data-financials="annual"')->assertSeeHtml('data-financials="income"')
            ->assertSeeHtml('data-financials="balance"')->assertSeeHtml('data-financials="cashflow"')
            ->assertSee('Total revenue')->assertSee('Net income')->assertSee('Total assets')->assertSee('Operating cash flow')
            ->assertSee('Weird Other Item')
            ->assertSee('30 Sep 2026')->assertSee('31 Dec 2025')->assertDontSee('30 Sep 2025')
            ->assertSee('Rp 10.0T')->assertSee('Rp 1,500.0T')
            ->assertSee('N/A')
            ->assertSee('31 Dec 2026')->assertDontSee('31 Dec 2022')
            ->assertSee('Revenue CAGR: N/A (Pending source)');

        // 4 annual periods: 2026..2023; the total_equity row exists with N/A everywhere.
        $page->assertSeeHtml('data-line-item="total_equity"');
    }

    /** STK-7 */
    public function test_stk_7_financials_without_any_statements_show_an_empty_state(): void
    {
        $this->tab($this->bbca(), 'financials')->assertOk()->assertSee('No financial statements available yet.');
    }

    /** STK-8 */
    public function test_stk_8_ownership_shows_percentages_count_free_float_and_pending_notes(): void
    {
        $stock = $this->bbca(ratios: ['shares_outstanding' => 123_000_000_000, 'float_shares' => 49_200_000_000]);
        StockOwnership::factory()->create(['stock_id' => $stock->id, 'insiders_pct' => 54.94, 'institutions_pct' => 30.5, 'institutions_float_pct' => 67.7, 'institutions_count' => 412]);

        $this->tab($stock, 'ownership')
            ->assertSee('54.94%')->assertSee('30.50%')->assertSee('67.70%')->assertSee('412')
            ->assertSeeHtml('data-ownership="free_float"')->assertSee('40.00%')
            ->assertSee('Holders above 5%')->assertSee('Foreign versus domestic ownership')->assertSee('KSEI investor types')
            ->assertSee('Pending source');
    }

    /** STK-8 */
    public function test_stk_8_ownership_without_data_shows_na(): void
    {
        $this->tab(Stock::factory()->create(), 'ownership')->assertOk()->assertSee('N/A')->assertSee('Pending source');
    }

    /** STK-9 */
    public function test_stk_9_dividends_show_the_history_by_year_yield_payout_and_next_ex_date(): void
    {
        $stock = $this->bbca(ratios: ['dividend_yield' => 2.4, 'payout_ratio' => 45.5]);
        foreach ([['2026-03-10', 150.5], ['2026-09-10', 100], ['2025-03-10', 200], ['2019-03-10', 999]] as [$date, $amount]) {
            CorporateEvent::factory()->create(['stock_id' => $stock->id, 'date' => $date, 'amount' => $amount]);
        }
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-28', 'amount' => null]);

        $this->tab($stock, 'dividends')
            ->assertSee('2.40%')->assertSee('45.50%')
            ->assertSee('10 Mar 2026')->assertSee('Rp 150.50')->assertSee('Rp 200.00')
            ->assertDontSee('Rp 999.00')
            ->assertSee('28 Dec 2026')
            ->assertSeeHtml('data-year="2026"')->assertSee('Rp 250.50')
            ->assertSee('Payment dates: N/A (Pending source)');
    }

    /** STK-9 */
    public function test_stk_9_dividends_without_history_show_an_empty_state_and_na(): void
    {
        $this->tab(Stock::factory()->create(), 'dividends')->assertOk()->assertSee('No dividends in the last 5 years.')->assertSee('N/A');
    }

    /** STK-2a */
    public function test_stk_2a_the_technical_tab_embeds_the_tradingview_advanced_chart(): void
    {
        $page = $this->tab($this->bbca(), 'technical');

        $page->assertSeeHtml('data-tradingview')
            ->assertSeeHtml('data-symbol="IDX:BBCA"')
            ->assertSeeHtml('data-interval="D"')
            ->assertSeeHtml('data-theme="dark"')
            ->assertSeeHtml('data-timezone="Asia/Jakarta"')
            ->assertSeeHtml('data-locale="en"')
            ->assertSeeHtml('data-src="https://s3.tradingview.com/external-embedding/embed-widget-advanced-chart.js"')
            ->assertSeeHtml('https://www.tradingview.com/symbols/IDX-BBCA/')
            ->assertSee('by TradingView')
            ->assertSee('as of the previous Trading Day');
    }

    /** STK-2a */
    public function test_stk_2a_the_widget_is_only_present_on_the_technical_tab_and_follows_the_locale(): void
    {
        $stock = $this->bbca();

        $this->tab($stock, 'overview')->assertDontSeeHtml('data-tradingview');

        app()->setLocale('id');
        $this->tab($stock, 'technical')->assertSeeHtml('data-locale="id_ID"');
    }
}
