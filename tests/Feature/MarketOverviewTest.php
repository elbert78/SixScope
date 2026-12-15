<?php

namespace Tests\Feature;

use App\Models\Stock;
use App\Models\StockQuote;
use App\Models\StockRatio;
use App\Services\Markets\MarketOverviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * @param  array<string, mixed>  $ratios
     */
    private function stock(string $ticker, ?string $sector, ?float $marketCap, float $price, float $previousClose, int $volume = 1000, array $ratios = [], ?float $value = null): Stock
    {
        $stock = Stock::factory()->create(['ticker' => $ticker, 'sector' => $sector, 'market_cap' => $marketCap, 'price' => $price, 'previous_close' => $previousClose]);
        StockQuote::factory()->create(['stock_id' => $stock->id, 'price' => $price, 'previous_close' => $previousClose, 'volume' => $volume, 'value' => $value ?? $price * $volume]);

        if ($ratios !== []) {
            StockRatio::factory()->create(['stock_id' => $stock->id] + $ratios);
        }

        return $stock;
    }

    private function service(): MarketOverviewService
    {
        return app(MarketOverviewService::class);
    }

    public function test_mkt_2_heatmap_groups_active_stocks_with_a_quote_by_sector_with_totals(): void
    {
        $this->stock('BBCA', 'Financials', 900, 110, 100);
        $this->stock('BBRI', 'Financials', 600, 95, 100);
        $this->stock('TLKM', 'Telecom', 800, 100, 100);
        Stock::factory()->create(['ticker' => 'NOQ', 'sector' => 'Financials']); // no Quote
        $inactive = $this->stock('OLDX', 'Financials', 999, 100, 100);
        $inactive->update(['is_active' => false]);

        $heatmap = $this->service()->heatmap();

        $this->assertCount(2, $heatmap);
        $this->assertSame('Financials', $heatmap[0]['sector']);
        $this->assertSame(1500.0, $heatmap[0]['market_cap']);
        $this->assertSame(['BBCA', 'BBRI'], array_column($heatmap[0]['stocks'], 'ticker'));
        $this->assertSame(['ticker' => 'BBCA', 'name' => Stock::where('ticker', 'BBCA')->value('name'), 'market_cap' => 900.0, 'change_percent' => 10.0], $heatmap[0]['stocks'][0]);
        $this->assertSame(-5.0, $heatmap[0]['stocks'][1]['change_percent']);
        $this->assertSame('Telecom', $heatmap[1]['sector']);
        $this->assertSame(800.0, $heatmap[1]['market_cap']);
    }

    public function test_mkt_3_sector_table_has_weighted_change_breadth_and_medians(): void
    {
        $this->stock('AAAA', 'Financials', 300, 110, 100, ratios: ['pe' => 10, 'pbv' => 1]);   // +10%
        $this->stock('BBBB', 'Financials', 100, 90, 100, ratios: ['pe' => 20, 'pbv' => null]); // -10%
        $this->stock('CCCC', 'Financials', 100, 100, 100, ratios: ['pe' => null, 'pbv' => 3]); // 0%
        $this->stock('DDDD', 'Energy', 50, 100, 100);

        $table = collect($this->service()->sectorTable())->keyBy('sector');

        $financials = $table['Financials'];
        $this->assertSame(3, $financials['stocks']);
        $this->assertSame(500.0, $financials['market_cap']);
        // (300 x 10 + 100 x -10 + 100 x 0) / 500 = 4
        $this->assertEqualsWithDelta(4.0, $financials['change_percent'], 0.0001);
        $this->assertSame(1, $financials['advancers']);
        $this->assertSame(1, $financials['decliners']);
        $this->assertSame(1, $financials['unchanged']);
        $this->assertSame(15.0, $financials['median_pe']);
        $this->assertSame(2.0, $financials['median_pbv']);
        $this->assertNull($table['Energy']['median_pe']);
        $this->assertSame('Financials', $this->service()->sectorTable()[0]['sector']);
    }

    public function test_mkt_4_most_active_ranks_by_traded_value_and_respects_the_limit(): void
    {
        foreach (range(1, 12) as $i) {
            $this->stock(sprintf('T%03d', $i), 'Financials', 100, 100, 100, value: $i * 1_000_000);
        }
        Stock::factory()->create(['ticker' => 'ZZZZ']);

        $rows = $this->service()->mostActive();

        $this->assertCount(10, $rows);
        $this->assertSame('T012', $rows[0]['ticker']);
        $this->assertSame('T003', $rows[9]['ticker']);
        $this->assertSame(['T012', 'T011'], array_column($this->service()->mostActive(2), 'ticker'));
    }

    public function test_mkt_4_volume_surge_ranks_by_volume_over_the_three_month_average(): void
    {
        $this->stock('LOWX', 'Financials', 100, 100, 100, volume: 1_000_000, ratios: ['avg_volume_3m' => 1_000_000]);
        $this->stock('HIGH', 'Financials', 100, 100, 100, volume: 5_000_000, ratios: ['avg_volume_3m' => 1_000_000]);
        $this->stock('MIDD', 'Financials', 100, 100, 100, volume: 3_000_000, ratios: ['avg_volume_3m' => 1_500_000]);
        $this->stock('NOAV', 'Financials', 100, 100, 100, volume: 9_000_000);

        $rows = $this->service()->volumeSurge();

        $this->assertSame(['HIGH', 'MIDD', 'LOWX'], array_column($rows, 'ticker'));
        $this->assertSame(5.0, $rows[0]['multiple']);
        $this->assertSame(2.0, $rows[1]['multiple']);
        $this->assertSame(1_000_000, $rows[0]['average_volume']);
        $this->assertSame(['HIGH'], array_column($this->service()->volumeSurge(1), 'ticker'));
    }

    public function test_breadth_counts_advancers_decliners_and_unchanged(): void
    {
        $this->stock('UPPP', 'A', 100, 110, 100);
        $this->stock('DOWN', 'A', 100, 90, 100);
        $this->stock('FLAT', 'A', 100, 100, 100);
        $this->stock('FLT2', 'A', 100, 100, 100);

        $this->assertSame(['advancers' => 1, 'decliners' => 1, 'unchanged' => 2, 'total' => 4], $this->service()->breadth());
    }
}
