<?php

namespace Tests\Feature;

use App\Models\FinancialStatement;
use App\Models\RatioSnapshot;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\StockRatio;
use App\Services\Valuation\ValuationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ValuationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-15 19:05:00', 'Asia/Jakarta'));
    }

    /**
     * @param  array<string, mixed>  $ratios
     */
    private function stock(string $industry, string $sector, array $ratios = [], array $attributes = []): Stock
    {
        $stock = Stock::factory()->create($attributes + ['industry' => $industry, 'sector' => $sector]);
        StockRatio::factory()->create($ratios + ['stock_id' => $stock->id]);

        return $stock;
    }

    private function valuation(Stock $stock, string $metric): array
    {
        return app(ValuationService::class)->forStock($stock->fresh())[$metric];
    }

    public function test_stk_5_peer_group_is_the_industry_when_it_has_at_least_five_active_stocks(): void
    {
        $stock = $this->stock('Banks - Regional', 'Financial Services');
        foreach (range(1, 4) as $i) {
            $this->stock('Banks - Regional', 'Financial Services');
        }
        $this->stock('Insurance', 'Financial Services');

        $group = app(ValuationService::class)->peerGroup($stock);

        $this->assertSame(['scope' => 'industry', 'label' => 'Banks - Regional'], $group);
    }

    public function test_stk_5_peer_group_falls_back_to_the_sector_when_the_industry_has_fewer_than_five_active_stocks(): void
    {
        $stock = $this->stock('Banks - Regional', 'Financial Services', ['pbv' => 2]);
        foreach (range(1, 3) as $i) {
            $this->stock('Banks - Regional', 'Financial Services', ['pbv' => 1]);
        }
        // The 5th bank is Inactive, so it does not count towards the 5.
        $this->stock('Banks - Regional', 'Financial Services', ['pbv' => 1], ['is_active' => false]);
        $this->stock('Insurance', 'Financial Services', ['pbv' => 3]);

        $result = $this->valuation($stock, 'pbv');

        $this->assertSame('sector', $result['peer_scope']);
        $this->assertSame('Financial Services', $result['peer_label']);
        $this->assertSame(4, $result['peer_count'], '3 banks + 1 insurer, the Inactive stock left out');
    }

    public function test_stk_5_percentile_and_median_over_active_peers_with_a_value(): void
    {
        $stock = $this->stock('Banks - Regional', 'Financial Services', ['pbv' => 2.5, 'roe' => 10]);
        foreach ([1, 2, 3, 4, 5] as $pbv) {
            $this->stock('Banks - Regional', 'Financial Services', ['pbv' => $pbv, 'roe' => $pbv * 10]);
        }
        $this->stock('Banks - Regional', 'Financial Services', ['pbv' => null, 'roe' => null]);
        $this->stock('Banks - Regional', 'Financial Services', ['pbv' => 100, 'roe' => 100], ['is_active' => false]);

        $pbv = $this->valuation($stock, 'pbv');

        $this->assertSame('industry', $pbv['peer_scope']);
        $this->assertSame('Banks - Regional', $pbv['peer_label']);
        $this->assertSame(5, $pbv['peer_count'], 'Missing and Inactive peers are excluded');
        $this->assertEquals(3.0, $pbv['peer_median']);
        $this->assertEquals(2.5, $pbv['value']);
        $this->assertSame(40.0, $pbv['percentile'], '1 and 2 are lower');
        $this->assertSame(60.0, $pbv['percent_higher']);
        $this->assertSame('lower_is_better', $pbv['direction']);

        $roe = $this->valuation($stock, 'roe');
        $this->assertSame('higher_is_better', $roe['direction']);
        $this->assertSame(0.0, $roe['percentile']);
        $this->assertSame(80.0, $roe['percent_higher'], 'the peer with an equal ROE is neither lower nor higher');
    }

    public function test_stk_5_the_median_of_an_even_number_of_peers_is_the_midpoint(): void
    {
        $stock = $this->stock('Coal', 'Energy', ['pe' => 8]);
        foreach ([2, 4, 6, 10] as $pe) {
            $this->stock('Coal', 'Energy', ['pe' => $pe]);
        }

        $this->assertEquals(5.0, $this->valuation($stock, 'pe')['peer_median']);
    }

    public function test_stk_5_a_missing_value_has_no_percentile_but_still_shows_the_peer_median(): void
    {
        $stock = $this->stock('Coal', 'Energy', ['pe' => null]);
        foreach ([2, 4, 6, 10] as $pe) {
            $this->stock('Coal', 'Energy', ['pe' => $pe]);
        }

        $result = $this->valuation($stock, 'pe');

        $this->assertNull($result['value']);
        $this->assertNull($result['percentile']);
        $this->assertNull($result['percent_higher']);
        $this->assertEquals(5.0, $result['peer_median']);
        $this->assertSame(4, $result['peer_count']);
    }

    public function test_stk_5_a_stock_without_industry_or_sector_has_no_peer_group(): void
    {
        $stock = Stock::factory()->create(['industry' => null, 'sector' => null]);
        StockRatio::factory()->create(['stock_id' => $stock->id]);

        $result = $this->valuation($stock, 'pe');

        $this->assertNull($result['peer_scope']);
        $this->assertNull($result['peer_label']);
        $this->assertSame(0, $result['peer_count']);
        $this->assertNull($result['peer_median']);
        $this->assertNull($result['percentile']);
    }

    public function test_stk_6_pe_history_divides_closes_by_the_annual_eps_of_the_latest_fiscal_year_before_the_date(): void
    {
        $stock = $this->stock('Coal', 'Energy', ['pe' => 14, 'shares_outstanding' => 100]);
        foreach (['2023-12-31' => 1000, '2024-12-31' => 2000, '2025-12-31' => 4000] as $end => $netIncome) {
            FinancialStatement::factory()->create(['stock_id' => $stock->id, 'period_end' => $end, 'value' => $netIncome]);
        }
        foreach (['2023-06-01' => 100, '2024-03-01' => 100, '2024-12-31' => 200, '2025-06-02' => 600, '2026-03-02' => 800, '2022-01-03' => 50] as $date => $close) {
            StockPrice::create(['stock_id' => $stock->id, 'date' => $date, 'close' => $close]);
        }

        $band = $this->valuation($stock, 'pe')['history'];

        // 2022-01-03 is older than 4 years and 2023-06-01 has no earlier fiscal year; 2024-12-31 still uses FY2023 (EPS 10).
        $this->assertSame(4, $band['points']);
        $this->assertEquals(10.0, $band['min']);
        $this->assertEquals(30.0, $band['max']);
        $this->assertEquals(20.0, $band['median']);
        $this->assertEquals(14.0, $band['current']);
        $this->assertSame(2.0, $band['years']);
        $this->assertSame('2024-03-01', $band['from']);
        $this->assertSame('2026-03-02', $band['to']);
    }

    public function test_stk_6_a_fiscal_year_with_a_loss_leaves_those_days_missing(): void
    {
        $stock = $this->stock('Coal', 'Energy', ['shares_outstanding' => 100]);
        FinancialStatement::factory()->create(['stock_id' => $stock->id, 'period_end' => '2024-12-31', 'value' => -500]);
        FinancialStatement::factory()->create(['stock_id' => $stock->id, 'period_end' => '2025-12-31', 'value' => 1000]);
        foreach (['2025-03-03' => 100, '2026-03-02' => 200, '2026-04-01' => 300] as $date => $close) {
            StockPrice::create(['stock_id' => $stock->id, 'date' => $date, 'close' => $close]);
        }

        $band = $this->valuation($stock, 'pe')['history'];

        $this->assertSame(2, $band['points']);
        $this->assertEquals(20.0, $band['min']);
        $this->assertEquals(30.0, $band['max']);
    }

    public function test_stk_6_pbv_history_covers_the_last_five_quarters_using_equity_per_share(): void
    {
        $stock = $this->stock('Banks - Regional', 'Financial Services', ['pbv' => 1.8, 'shares_outstanding' => 100]);
        foreach (['2024-12-31' => 5000, '2026-03-31' => 10000, '2026-06-30' => 20000] as $end => $equity) {
            FinancialStatement::factory()->quarterly()->lineItem('balance', 'total_equity')->create(['stock_id' => $stock->id, 'period_end' => $end, 'value' => $equity]);
        }
        foreach (['2025-01-02' => 100, '2026-04-01' => 150, '2026-07-01' => 400] as $date => $close) {
            StockPrice::create(['stock_id' => $stock->id, 'date' => $date, 'close' => $close]);
        }

        $band = $this->valuation($stock, 'pbv')['history'];

        // 2025-01-02 is outside the 5 quarters.
        $this->assertSame(2, $band['points']);
        $this->assertEquals(1.5, $band['min']);
        $this->assertEquals(2.0, $band['max']);
        $this->assertEquals(1.75, $band['median']);
        $this->assertSame(0.2, $band['years']);
    }

    public function test_stk_6_ratio_snapshots_extend_and_override_the_derived_history(): void
    {
        $stock = $this->stock('Coal', 'Energy', ['pe' => 14, 'shares_outstanding' => 100]);
        FinancialStatement::factory()->create(['stock_id' => $stock->id, 'period_end' => '2023-12-31', 'value' => 1000]);
        foreach (['2024-03-01' => 100, '2024-06-03' => 200] as $date => $close) {
            StockPrice::create(['stock_id' => $stock->id, 'date' => $date, 'close' => $close]);
        }
        RatioSnapshot::factory()->create(['stock_id' => $stock->id, 'date' => '2024-03-01', 'pe' => 12]);
        RatioSnapshot::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-14', 'pe' => 15]);

        $band = $this->valuation($stock, 'pe')['history'];

        $this->assertSame(3, $band['points'], 'derived 2024-03-01 is replaced by the snapshot, 2024-06-03 and 2026-12-14 remain');
        $this->assertEquals(12.0, $band['min']);
        $this->assertEquals(20.0, $band['max']);
        $this->assertEquals(15.0, $band['median']);
        $this->assertSame('2026-12-14', $band['to']);
    }

    public function test_stk_6_other_metrics_retain_single_snapshots_and_ignore_null_values(): void
    {
        $stock = $this->stock('Coal', 'Energy', ['roe' => 12, 'ps' => 2]);
        RatioSnapshot::factory()->create(['stock_id' => $stock->id, 'date' => '2025-12-15', 'roe' => 10, 'ps' => 1]);

        $this->assertSame(1, $this->valuation($stock, 'roe')['history']['points']);

        RatioSnapshot::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-14', 'roe' => 20, 'ps' => null]);

        $roe = $this->valuation($stock, 'roe')['history'];
        $this->assertSame(2, $roe['points']);
        $this->assertEquals(10.0, $roe['min']);
        $this->assertEquals(20.0, $roe['max']);
        $this->assertEquals(15.0, $roe['median']);
        $this->assertEquals(12.0, $roe['current']);
        $this->assertSame(1.0, $roe['years']);
        $this->assertSame(1, $this->valuation($stock, 'ps')['history']['points'], 'a null snapshot value is not a point');
    }

    public function test_stk_6_snapshots_older_than_five_years_are_ignored(): void
    {
        $stock = $this->stock('Coal', 'Energy', ['roe' => 12]);
        RatioSnapshot::factory()->create(['stock_id' => $stock->id, 'date' => '2021-01-04', 'roe' => 1]);
        RatioSnapshot::factory()->create(['stock_id' => $stock->id, 'date' => '2022-01-03', 'roe' => 2]);
        RatioSnapshot::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-14', 'roe' => 3]);

        $this->assertSame(2, $this->valuation($stock, 'roe')['history']['points']);
    }

    public function test_stk_5_a_stock_with_no_ratios_returns_missing_values_without_failing(): void
    {
        $stock = Stock::factory()->create(['industry' => 'Coal', 'sector' => 'Energy']);

        $result = app(ValuationService::class)->forStock($stock);

        $this->assertSame(['pe', 'pbv', 'ps', 'roe', 'dividend_yield'], array_keys($result));
        $this->assertNull($result['pe']['value']);
        $this->assertNull($result['pe']['history']);
    }

    public function test_stk_5_one_stock_page_needs_only_a_handful_of_queries(): void
    {
        $stock = $this->stock('Coal', 'Energy', ['shares_outstanding' => 100]);
        foreach (range(1, 20) as $i) {
            $this->stock('Coal', 'Energy');
        }
        $stock = $stock->fresh();

        DB::enableQueryLog();
        app(ValuationService::class)->forStock($stock);

        $this->assertLessThanOrEqual(9, count(DB::getQueryLog()));
    }

    public function test_stk_3_ratios_are_a_cheap_relation_for_the_screener(): void
    {
        $stock = $this->stock('Coal', 'Energy', ['pe' => 11]);

        $this->assertEquals(11, Stock::with('ratios')->find($stock->id)->ratios->pe);
        $this->assertSame([$stock->id], Stock::whereHas('ratios', fn ($query) => $query->where('pe', '<', 12))->pluck('id')->all());
    }
}
