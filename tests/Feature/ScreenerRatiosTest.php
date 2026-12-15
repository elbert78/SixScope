<?php

namespace Tests\Feature;

use App\Livewire\Screener;
use App\Models\SavedScreen;
use App\Models\Stock;
use App\Models\StockRatio;
use App\Models\User;
use App\Support\RatioCatalog;
use App\Support\StockScreen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScreenerRatiosTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $stock
     * @param  array<string, mixed>  $ratios  every other Ratio is Missing
     */
    private function stock(string $ticker, array $stock = [], array $ratios = []): Stock
    {
        $created = Stock::factory()->create($stock + ['ticker' => $ticker, 'name' => "{$ticker} Corp"]);
        StockRatio::factory()->create([...array_fill_keys(StockRatio::NUMERIC_COLUMNS, null), ...$ratios, 'stock_id' => $created->id]);

        return $created;
    }

    private function tickers(array $filters = [], ?string $sortBy = null, string $direction = 'asc'): array
    {
        return StockScreen::query($filters, null, $sortBy, $direction)->pluck('ticker')->all();
    }

    /** SCR-2 */
    public function test_scr_2_every_numeric_ratio_can_be_filtered_by_min_and_max(): void
    {
        $this->stock('LOWW', ratios: array_fill_keys(RatioCatalog::screenable(), 1));
        $this->stock('HIGH', ratios: array_fill_keys(RatioCatalog::screenable(), 100));

        foreach (array_diff(RatioCatalog::screenable(), ['market_cap']) as $key) {
            $scale = RatioCatalog::DEFINITIONS[$key]['scale'] ?? 1;
            $this->assertSame(['HIGH'], $this->tickers(["{$key}_min" => 50 / $scale * 1]), "{$key} min");
            $this->assertSame(['LOWW'], $this->tickers(["{$key}_max" => 50 / $scale * 1]), "{$key} max");
        }
    }

    /** SCR-2 */
    public function test_scr_2_bounds_use_the_filter_unit_trillions_and_millions(): void
    {
        $this->stock('AAAA', ratios: ['total_debt' => 5e12, 'shares_outstanding' => 2_000_000_000]);
        $this->stock('BBBB', ratios: ['total_debt' => 0.5e12, 'shares_outstanding' => 200_000_000]);

        $this->assertSame(['AAAA'], $this->tickers(['total_debt_min' => 1]));
        $this->assertSame(['BBBB'], $this->tickers(['shares_outstanding_max' => 500]));
    }

    /** SCR-2 */
    public function test_scr_2_sorts_on_new_ratios_with_missing_last_in_both_directions(): void
    {
        $this->stock('AAAA', ratios: ['roe' => null, 'pbv' => null]);
        $this->stock('BBBB', ratios: ['roe' => 5, 'pbv' => 2]);
        $this->stock('CCCC', ratios: ['roe' => 15, 'pbv' => 1]);

        $this->assertSame(['CCCC', 'BBBB', 'AAAA'], $this->tickers(sortBy: 'roe', direction: 'desc'));
        $this->assertSame(['BBBB', 'CCCC', 'AAAA'], $this->tickers(sortBy: 'roe', direction: 'asc'));
        $this->assertSame(['CCCC', 'BBBB', 'AAAA'], $this->tickers(sortBy: 'pbv', direction: 'asc'));
    }

    /** SCR-5 */
    public function test_scr_5_missing_values_fail_active_filters_and_are_never_zero(): void
    {
        $this->stock('AAAA', ratios: ['roe' => null, 'der' => null]);
        $this->stock('BBBB', ratios: ['roe' => 0.0, 'der' => 0.0]);
        $this->stock('CCCC', ratios: ['roe' => 12, 'der' => 1.5]);

        $this->assertSame(['BBBB'], $this->tickers(['roe_max' => 5]));
        $this->assertSame(['BBBB'], $this->tickers(['der_max' => 0.5]));
        $this->assertSame(['BBBB', 'CCCC'], $this->tickers(['roe_min' => 0]));
        $this->assertSame(['AAAA', 'BBBB', 'CCCC'], $this->tickers());
    }

    /** SCR-5 */
    public function test_scr_5_a_stock_without_a_ratio_row_fails_ratio_filters_but_shows_unfiltered(): void
    {
        Stock::factory()->create(['ticker' => 'NORA']);
        $this->stock('WITH', ratios: ['pe' => 10]);

        $this->assertSame(['WITH'], $this->tickers(['pe_max' => 100]));
        $this->assertSame(['NORA', 'WITH'], $this->tickers());
        Livewire::test(Screener::class)->assertSee('NORA');
    }

    /** SCR-3 */
    public function test_scr_3_filters_by_sector_industry_and_lq45(): void
    {
        $this->stock('AAAA', ['sector' => 'Financials', 'industry' => 'Banks - Regional', 'is_lq45' => true]);
        $this->stock('BBBB', ['sector' => 'Financials', 'industry' => 'Insurance', 'is_lq45' => false]);
        $this->stock('CCCC', ['sector' => 'Energy', 'industry' => 'Coal', 'is_lq45' => true]);

        $this->assertSame(['AAAA', 'BBBB'], $this->tickers(['sector' => 'Financials']));
        $this->assertSame(['BBBB'], $this->tickers(['sector' => 'Financials', 'industry' => 'Insurance']));
        $this->assertSame(['AAAA', 'CCCC'], $this->tickers(['lq45' => '1']));
        $this->assertSame(['CCCC'], $this->tickers(['lq45' => '1', 'sector' => 'Energy']));
        $this->assertSame(['AAAA', 'BBBB', 'CCCC'], $this->tickers(['lq45' => '']));
    }

    /** SCR-3 */
    public function test_scr_3_the_industry_select_depends_on_the_sector_and_stale_industries_reset(): void
    {
        $this->stock('AAAA', ['sector' => 'Financials', 'industry' => 'Banks - Regional']);
        $this->stock('CCCC', ['sector' => 'Energy', 'industry' => 'Coal']);

        $c = Livewire::test(Screener::class)
            ->assertViewHas('industries', fn ($industries) => $industries->all() === ['Banks - Regional', 'Coal'])
            ->set('filters.sector', 'Energy')
            ->assertViewHas('industries', fn ($industries) => $industries->all() === ['Coal'])
            ->set('filters.industry', 'Coal')
            ->assertSet('filters.industry', 'Coal');

        $this->assertSame(['CCCC'], $c->viewData('stocks')->pluck('ticker')->all());

        $c->set('filters.sector', 'Financials')->assertSet('filters.industry', '');
        $this->assertSame(['AAAA'], $c->viewData('stocks')->pluck('ticker')->all());
    }

    /** SCR-3 */
    public function test_scr_3_the_lq45_checkbox_filters_the_page(): void
    {
        $this->stock('AAAA', ['is_lq45' => true]);
        $this->stock('BBBB', ['is_lq45' => false]);

        $c = Livewire::test(Screener::class)->set('filters.lq45', true)->assertSet('filters.lq45', '1');

        $this->assertSame(['AAAA'], $c->viewData('stocks')->pluck('ticker')->all());
    }

    /** SCR-4 */
    public function test_scr_4_the_default_columns_and_the_picker(): void
    {
        $this->stock('AAAA', ratios: ['pe' => 9, 'pbv' => 1.25, 'roe' => 14]);

        $c = Livewire::test(Screener::class)->assertSet('columns', Screener::DEFAULT_COLUMNS)
            ->assertSeeHtml('data-col="roe"')->assertSeeHtml('data-col="pbv"')->assertDontSeeHtml('data-col="beta"')->assertSeeHtml('data-column-picker');

        $c->set('columns', ['name', 'beta', 'bogus'])
            ->assertSet('columns', ['ticker', 'name', 'beta'])
            ->assertSeeHtml('data-col="beta"')->assertDontSeeHtml('data-col="roe"')->assertDontSeeHtml('data-col="pbv"');
    }

    /** SCR-4 */
    public function test_scr_4_chosen_columns_are_saved_with_the_screen_and_restored(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Screener::class)
            ->set('columns', ['name', 'roe', 'der'])->set('filters.pe_max', '15')
            ->set('saveName', 'Mine')->call('saveScreen')->assertHasNoErrors();

        $screen = $user->savedScreens()->firstWhere('name', 'Mine');
        $this->assertSame(['ticker', 'name', 'roe', 'der'], $screen->columns);

        Livewire::actingAs($user)->test(Screener::class)
            ->assertSet('columns', Screener::DEFAULT_COLUMNS)
            ->call('loadScreen', $screen->id)
            ->assertSet('columns', ['ticker', 'name', 'roe', 'der']);
    }

    /** SCR-4 */
    public function test_scr_4_a_screen_saved_without_columns_loads_the_default_columns(): void
    {
        $user = User::factory()->create();
        $screen = SavedScreen::factory()->for($user)->create(['filters' => ['pe_max' => 15], 'columns' => null]);

        Livewire::actingAs($user)->test(Screener::class)->set('columns', ['name'])->call('loadScreen', $screen->id)
            ->assertSet('columns', Screener::DEFAULT_COLUMNS);
    }

    /** SCR-1, SCR-3 */
    public function test_scr_1_sector_industry_and_lq45_are_saved_with_the_screen(): void
    {
        $this->stock('AAAA', ['sector' => 'Financials', 'industry' => 'Banks - Regional', 'is_lq45' => true], ['pe' => 10]);
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Screener::class)
            ->set('filters.sector', 'Financials')->set('filters.industry', 'Banks - Regional')->set('filters.lq45', true)
            ->set('saveName', 'Banks')->call('saveScreen');

        $filters = $user->savedScreens()->firstWhere('name', 'Banks')->filters;
        $this->assertEquals(['sector' => 'Financials', 'industry' => 'Banks - Regional', 'lq45' => 1], $filters);

        Livewire::actingAs($user)->test(Screener::class)->call('loadScreen', $user->savedScreens()->first()->id)
            ->assertSet('filters.sector', 'Financials')->assertSet('filters.lq45', '1');
    }

    /** SCR-1 */
    public function test_scr_1_old_saved_screens_with_the_first_screener_keys_still_load(): void
    {
        $this->stock('AAAA', ['market_cap' => 500e12], ['pe' => 10, 'dividend_yield' => 5, 'revenue_growth' => 12]);
        $this->stock('BBBB', ['market_cap' => 50e12], ['pe' => 25, 'dividend_yield' => 1, 'revenue_growth' => -3]);
        $user = User::factory()->create();
        $screen = $user->savedScreens()->create([
            'name' => 'Old',
            'filters' => ['market_cap_min' => 100, 'pe_max' => 15, 'dividend_yield_min' => 3, 'revenue_growth_min' => 0, 'pe_ratio_min' => 5],
            'sort_by' => 'pe_ratio', 'sort_direction' => 'desc',
        ]);

        $c = Livewire::actingAs($user)->test(Screener::class)->call('loadScreen', $screen->id)
            ->assertSet('filters.market_cap_min', '100')->assertSet('filters.pe_max', '15')
            ->assertSet('filters.dividend_yield_min', '3')->assertSet('filters.revenue_growth_min', '0')
            ->assertSet('filters.pe_min', '5')
            ->assertSet('sortBy', 'pe')->assertSet('sortDirection', 'desc')
            ->assertSet('columns', Screener::DEFAULT_COLUMNS);

        $this->assertSame(['AAAA'], $c->viewData('stocks')->pluck('ticker')->all());
    }

    /** SCR-1 */
    public function test_scr_1_the_legacy_sort_and_filter_names_work_in_the_screen_query(): void
    {
        $this->stock('AAAA', ratios: ['pe' => 5]);
        $this->stock('BBBB', ratios: ['pe' => 15]);

        $this->assertSame(['BBBB', 'AAAA'], $this->tickers(sortBy: 'pe_ratio', direction: 'desc'));
        $this->assertSame('pe', StockScreen::modernKey('pe_ratio'));
        $this->assertSame('pbv_min', StockScreen::modernKey('pb_ratio_min'));
        $this->assertSame('roe', StockScreen::modernKey('roe'));
    }

    /** SCR-2 */
    public function test_scr_2_the_filter_inputs_cover_every_ratio_and_invalid_bounds_are_reported(): void
    {
        $c = Livewire::test(Screener::class);

        foreach (RatioCatalog::screenable() as $key) {
            $c->assertSeeHtml('wire:model.live.debounce.500ms="filters.'.$key.'_min"');
        }

        $c->assertSee('Market Cap (Rp T)')->assertSee('Dividend Yield (%)')
            ->set('filters.roe_min', '30')->set('filters.roe_max', '10')->assertHasErrors('filters.roe_min')
            ->set('filters.roe_min', 'abc')->assertHasErrors('filters.roe_min');
    }

    /** SCR-6 */
    public function test_scr_6_ratio_screens_stay_paged_at_fifty_and_do_not_n_plus_one(): void
    {
        foreach (range(1, 120) as $i) {
            Stock::factory()->withRatios(['roe' => $i])->create(['ticker' => 'S'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)]);
        }

        $c = Livewire::test(Screener::class)->call('sort', 'roe')->call('sort', 'roe');

        $this->assertCount(50, $c->viewData('stocks')->items());
        $this->assertSame('S120', $c->viewData('stocks')->items()[0]->ticker);
        $this->assertTrue($c->viewData('stocks')->items()[0]->relationLoaded('ratios'));
    }
}
