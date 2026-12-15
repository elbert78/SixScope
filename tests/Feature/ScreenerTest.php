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
        $missing = array_fill_keys(['pe', 'dividend_yield', 'revenue_growth'], null);
        Stock::factory()->withRatios(['pe' => 10, 'dividend_yield' => 5, 'revenue_growth' => 12])->create(['ticker' => 'AAAA', 'name' => 'Alpha Bank', 'market_cap' => 500 * $T]);
        Stock::factory()->withRatios(['pe' => 25, 'dividend_yield' => 1, 'revenue_growth' => -3])->create(['ticker' => 'BBBB', 'name' => 'Beta Mining', 'market_cap' => 50 * $T]);
        Stock::factory()->withRatios($missing)->create(['ticker' => 'CCCC', 'name' => 'Gamma Retail', 'market_cap' => null]);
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
        $c = Livewire::test(Screener::class)->set('search', 'x')->set('filters.pe_min', '5')->call('sort', 'pe')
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
        $c = Livewire::withQueryParams(['filters' => ['pe_min' => '20'], 'search' => 'beta', 'sortBy' => 'pe', 'sortDirection' => 'desc'])
            ->test(Screener::class)
            ->assertSet('filters.pe_min', '20')->assertSet('search', 'beta')->assertSet('sortBy', 'pe');
        $this->assertSame(['BBBB'], $this->tickers($c));
    }

    /** SCR-6 */
    public function test_scr_6_results_are_paged_at_fifty_rows(): void
    {
        foreach (range(1, 120) as $i) {
            Stock::factory()->create(['ticker' => 'S'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)]);
        }

        $c = Livewire::test(Screener::class);

        $this->assertCount(50, $this->tickers($c));
        $this->assertSame('S001', $this->tickers($c)[0]);
        $c->assertViewHas('stocks', fn ($stocks) => $stocks->total() === 120 && $stocks->lastPage() === 3)
            ->assertSee('Showing 1-50 of 120')
            ->call('nextPage');
        $this->assertSame('S051', $this->tickers($c)[0]);
        $c->call('nextPage');
        $this->assertCount(20, $this->tickers($c));
    }

    /** SCR-6 */
    public function test_scr_6_changing_filters_search_or_sort_returns_to_page_one_and_keeps_them(): void
    {
        foreach (range(1, 120) as $i) {
            Stock::factory()->withRatios(['pe' => $i])->create(['ticker' => 'S'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)]);
        }

        $c = Livewire::test(Screener::class)->call('nextPage')->assertSet('paginators.page', 2);

        $c->set('filters.pe_min', '10')->assertSet('paginators.page', 1);
        $this->assertSame('S010', $this->tickers($c)[0]);

        $c->call('nextPage')->call('sort', 'pe')->assertSet('paginators.page', 1)->assertSet('filters.pe_min', '10');
        $c->call('nextPage')->set('search', 'S0')->assertSet('paginators.page', 1);
        $c->call('nextPage')->call('resetFilters')->assertSet('paginators.page', 1);
    }

    /** SCR-6, SCR-1 */
    public function test_scr_6_a_saved_screen_loads_on_page_one(): void
    {
        foreach (range(1, 120) as $i) {
            Stock::factory()->withRatios(['pe' => $i])->create(['ticker' => 'S'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)]);
        }
        $user = User::factory()->create();
        $screen = $user->savedScreens()->create(['name' => 'Cheap', 'filters' => ['pe_max' => 100], 'sort_by' => 'pe', 'sort_direction' => 'desc']);

        $c = Livewire::actingAs($user)->test(Screener::class)->call('nextPage')->call('loadScreen', $screen->id)->assertSet('paginators.page', 1);

        $this->assertSame('S100', $this->tickers($c)[0]);
        $c->assertViewHas('stocks', fn ($stocks) => $stocks->total() === 100);
    }

    /** SCR-6 */
    public function test_scr_6_the_pagination_links_are_hidden_when_one_page_is_enough(): void
    {
        $this->stocks();

        Livewire::test(Screener::class)->assertDontSee('Next')->assertSee('Showing 1-3 of 3');
    }

    public function test_inactive_stocks_are_hidden_from_the_screener(): void
    {
        $this->stocks();
        Stock::factory()->inactive()->create(['ticker' => 'GONE', 'name' => 'Delisted Co']);

        $c = Livewire::test(Screener::class);

        $this->assertSame(['AAAA', 'BBBB', 'CCCC'], $this->tickers($c));
        $c->set('search', 'Delisted');
        $this->assertSame([], $this->tickers($c));
    }
}
