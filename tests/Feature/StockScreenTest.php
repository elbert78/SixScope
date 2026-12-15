<?php

namespace Tests\Feature;

use App\Models\Stock;
use App\Models\StockRatio;
use App\Support\StockScreen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes  `stocks` columns; every other key is a stock_ratios column (the rest stay Missing)
     */
    private function stock(string $ticker, array $attributes = []): Stock
    {
        $stockColumns = ['market_cap', 'price', 'previous_close', 'sector', 'industry', 'is_lq45', 'is_active', 'name'];
        $stockAttributes = array_intersect_key($attributes, array_flip($stockColumns));

        $stock = Stock::factory()->create($stockAttributes + ['ticker' => $ticker, 'name' => "{$ticker} Corp"]);
        StockRatio::factory()->create([...array_fill_keys(StockRatio::NUMERIC_COLUMNS, null), ...array_diff_key($attributes, $stockAttributes), 'stock_id' => $stock->id]);

        return $stock;
    }

    private function tickers(array $filters = [], ?string $search = null, ?string $sortBy = null, string $direction = 'asc'): array
    {
        return StockScreen::query($filters, $search, $sortBy, $direction)->pluck('ticker')->all();
    }

    public function test_market_cap_filter_is_in_trillions(): void
    {
        $this->stock('AAAA', ['market_cap' => 50e12]);
        $this->stock('BBBB', ['market_cap' => 500e12]);

        $this->assertSame(['BBBB'], $this->tickers(['market_cap_min' => 100]));
        $this->assertSame(['AAAA'], $this->tickers(['market_cap_max' => 100]));
        $this->assertSame(['AAAA', 'BBBB'], $this->tickers(['market_cap_min' => 50, 'market_cap_max' => 500]));
    }

    public function test_indicator_bounds_are_inclusive_and_combined(): void
    {
        $this->stock('AAAA', ['pe' => 10, 'dividend_yield' => 5]);
        $this->stock('BBBB', ['pe' => 10, 'dividend_yield' => 1]);
        $this->stock('CCCC', ['pe' => 20, 'dividend_yield' => 5]);

        $this->assertSame(['AAAA', 'BBBB'], $this->tickers(['pe_max' => 10]));
        $this->assertSame(['AAAA'], $this->tickers(['pe_max' => 10, 'dividend_yield_min' => 5]));
        $this->assertSame(['AAAA', 'CCCC'], $this->tickers(['dividend_yield_min' => 5]));
    }

    public function test_active_bound_excludes_missing_values(): void
    {
        $this->stock('AAAA', ['pe' => null, 'revenue_growth' => 5]);
        $this->stock('BBBB', ['pe' => 8, 'revenue_growth' => null]);

        $this->assertSame(['BBBB'], $this->tickers(['pe_max' => 100]));
        $this->assertSame(['BBBB'], $this->tickers(['pe_min' => 0]));
        $this->assertSame(['AAAA'], $this->tickers(['revenue_growth_min' => -100]));
        $this->assertSame(['AAAA', 'BBBB'], $this->tickers([]));
    }

    public function test_zero_dividend_yield_is_not_missing(): void
    {
        $this->stock('AAAA', ['dividend_yield' => 0]);

        $this->assertSame(['AAAA'], $this->tickers(['dividend_yield_max' => 1]));
    }

    public function test_empty_and_non_numeric_bounds_are_ignored(): void
    {
        $this->stock('AAAA', ['pe' => null]);

        $this->assertSame(['AAAA'], $this->tickers(['pe_min' => '', 'pe_max' => null, 'market_cap_min' => 'abc']));
    }

    public function test_sort_puts_nulls_last_in_both_directions(): void
    {
        $this->stock('AAAA', ['pe' => null]);
        $this->stock('BBBB', ['pe' => 5]);
        $this->stock('CCCC', ['pe' => 15]);

        $this->assertSame(['BBBB', 'CCCC', 'AAAA'], $this->tickers(sortBy: 'pe', direction: 'asc'));
        $this->assertSame(['CCCC', 'BBBB', 'AAAA'], $this->tickers(sortBy: 'pe', direction: 'desc'));
    }

    public function test_sort_by_price_change_percent(): void
    {
        $this->stock('AAAA', ['price' => 110, 'previous_close' => 100]);
        $this->stock('BBBB', ['price' => 90, 'previous_close' => 100]);
        $this->stock('CCCC', ['price' => null, 'previous_close' => 100]);

        $this->assertSame(['AAAA', 'BBBB', 'CCCC'], $this->tickers(sortBy: 'price_change_percent', direction: 'desc'));
        $this->assertSame(['BBBB', 'AAAA', 'CCCC'], $this->tickers(sortBy: 'price_change_percent', direction: 'asc'));
    }

    public function test_unknown_sort_column_falls_back_to_ticker(): void
    {
        $this->stock('BBBB');
        $this->stock('AAAA');

        $this->assertSame(['AAAA', 'BBBB'], $this->tickers(sortBy: 'id; drop table stocks', direction: 'desc'));
    }

    public function test_search_matches_ticker_or_name_case_insensitively(): void
    {
        $this->stock('BBCA', ['name' => 'Bank Central Asia Tbk']);
        $this->stock('TLKM', ['name' => 'Telkom Indonesia']);

        $this->assertSame(['BBCA'], $this->tickers(search: 'bbca'));
        $this->assertSame(['TLKM'], $this->tickers(search: 'TELKOM'));
        $this->assertSame(['BBCA'], $this->tickers(search: 'central asia'));
        $this->assertSame([], $this->tickers(search: 'zzz'));
        $this->assertSame([], $this->tickers(search: '%'));
    }

    public function test_price_change_accessors(): void
    {
        $stock = new Stock(['price' => 110, 'previous_close' => 100]);
        $this->assertEquals(10.0, $stock->price_change);
        $this->assertEquals(10.0, $stock->price_change_percent);

        $this->assertNull((new Stock(['price' => 110]))->price_change);
        $this->assertNull((new Stock(['previous_close' => 100]))->price_change_percent);
    }
}
