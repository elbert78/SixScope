<?php

namespace Tests\Feature;

use App\Livewire\Screener;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScreenerTest extends TestCase
{
    use RefreshDatabase;

    private function stocks(): void
    {
        $T = 1_000_000_000_000;
        Stock::factory()->create(['ticker' => 'AAAA', 'name' => 'Alpha Bank', 'market_cap' => 500 * $T, 'pe_ratio' => 10, 'dividend_yield' => 5, 'revenue_growth' => 12]);
        Stock::factory()->create(['ticker' => 'BBBB', 'name' => 'Beta Mining', 'market_cap' => 50 * $T, 'pe_ratio' => 25, 'dividend_yield' => 1, 'revenue_growth' => -3]);
        Stock::factory()->create(['ticker' => 'CCCC', 'name' => 'Gamma Retail', 'market_cap' => null, 'pe_ratio' => null, 'dividend_yield' => null, 'revenue_growth' => null]);
    }

    private function tickers($component): array
    {
        return $component->viewData('stocks')->pluck('ticker')->all();
    }

    public function test_page_renders_with_na_values(): void
    {
        $this->stocks();
        $this->withoutVite()->actingAs(User::factory()->create())->get('/screener')->assertOk()->assertSee('AAAA')->assertSee('N/A');
    }

    public function test_each_indicator_filters(): void
    {
        $this->stocks();
        foreach ([
            ['market_cap_min', '100', ['AAAA']],
            ['market_cap_max', '100', ['BBBB']],
            ['pe_min', '20', ['BBBB']],
            ['pe_max', '20', ['AAAA']],
            ['dividend_yield_min', '3', ['AAAA']],
            ['revenue_growth_max', '0', ['BBBB']],
        ] as [$key, $value, $expected]) {
            $c = Livewire::test(Screener::class)->set("filters.{$key}", $value);
            $this->assertSame($expected, $this->tickers($c), $key);
        }
    }

    public function test_filters_combine_and_exclude_nulls(): void
    {
        $this->stocks();
        $c = Livewire::test(Screener::class)->set('filters.pe_max', '30')->set('filters.dividend_yield_min', '2');
        $this->assertSame(['AAAA'], $this->tickers($c));
    }

    public function test_sorting_and_nulls_last(): void
    {
        $this->stocks();
        $c = Livewire::test(Screener::class)->call('sort', 'market_cap');
        $this->assertSame(['BBBB', 'AAAA', 'CCCC'], $this->tickers($c));
        $c->call('sort', 'market_cap');
        $this->assertSame(['AAAA', 'BBBB', 'CCCC'], $this->tickers($c));
        $c->call('sort', 'bogus')->assertSet('sortBy', 'market_cap');
    }

    public function test_search(): void
    {
        $this->stocks();
        $c = Livewire::test(Screener::class)->set('search', 'mining');
        $this->assertSame(['BBBB'], $this->tickers($c));
    }

    public function test_reset_clears_everything(): void
    {
        $this->stocks();
        $c = Livewire::test(Screener::class)->set('search', 'x')->set('filters.pe_min', '5')->call('sort', 'pe_ratio')
            ->call('resetFilters')
            ->assertSet('search', '')->assertSet('sortBy', '')->assertSet('filters.pe_min', '');
        $this->assertCount(3, $this->tickers($c));
    }

    public function test_validation_errors(): void
    {
        $this->stocks();
        Livewire::test(Screener::class)->set('filters.pe_min', '30')->set('filters.pe_max', '10')
            ->assertHasErrors('filters.pe_min');
        Livewire::test(Screener::class)->set('filters.pe_min', 'abc')->assertHasErrors('filters.pe_min');
    }

    public function test_empty_state(): void
    {
        $this->stocks();
        Livewire::test(Screener::class)->set('filters.pe_min', '999')->assertSee('No stocks match your filters');
    }

    public function test_url_hydrates_state(): void
    {
        $this->stocks();
        $c = Livewire::withQueryParams(['filters' => ['pe_min' => '20'], 'search' => 'beta', 'sortBy' => 'pe_ratio', 'sortDirection' => 'desc'])
            ->test(Screener::class)
            ->assertSet('filters.pe_min', '20')->assertSet('search', 'beta')->assertSet('sortBy', 'pe_ratio');
        $this->assertSame(['BBBB'], $this->tickers($c));
    }
}
