<?php

namespace Tests\Feature;

use App\Livewire\Compare;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompareTest extends TestCase
{
    use RefreshDatabase;

    private function stocks(string ...$tickers): void
    {
        foreach ($tickers as $ticker) {
            Stock::factory()->create(['ticker' => $ticker]);
        }
    }

    public function test_logged_in_users_can_open_the_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('compare'))->assertOk()->assertSee('Select at least 2 stocks to compare');
    }

    public function test_url_symbols_are_normalised(): void
    {
        $this->stocks('BBCA', 'BBRI');

        Livewire::withQueryParams(['symbols' => 'bbca, BBRI,bbca,ZZZZ'])
            ->test(Compare::class)
            ->assertSet('symbols', 'BBCA,BBRI')
            ->assertSet('ignored', ['ZZZZ'])
            ->assertSee('Ignored unknown symbol: ZZZZ');
    }

    public function test_more_than_five_are_capped(): void
    {
        $this->stocks('AAAA', 'BBBB', 'CCCC', 'DDDD', 'EEEE', 'FFFF', 'GGGG');

        Livewire::withQueryParams(['symbols' => 'AAAA,BBBB,CCCC,DDDD,EEEE,FFFF,GGGG'])
            ->test(Compare::class)
            ->assertSet('symbols', 'AAAA,BBBB,CCCC,DDDD,EEEE')
            ->assertSet('overflow', 2)
            ->assertSee('at most 5');
    }

    public function test_add_and_remove(): void
    {
        $this->stocks('BBCA', 'BBRI');

        Livewire::test(Compare::class)
            ->set('search', 'bbc')
            ->assertSee('BBCA')
            ->call('add', 'BBCA')
            ->assertSet('symbols', 'BBCA')
            ->assertSet('search', '')
            ->call('add', 'bbri')
            ->call('add', 'BBRI')
            ->assertSet('symbols', 'BBCA,BBRI')
            ->call('add', 'NOPE')
            ->assertSet('symbols', 'BBCA,BBRI')
            ->call('remove', 'BBCA')
            ->assertSet('symbols', 'BBRI')
            ->assertSee('Select at least 2 stocks to compare');
    }

    public function test_picker_is_disabled_at_five(): void
    {
        $this->stocks('AAAA', 'BBBB', 'CCCC', 'DDDD', 'EEEE', 'FFFF');

        Livewire::withQueryParams(['symbols' => 'AAAA,BBBB,CCCC,DDDD,EEEE'])
            ->test(Compare::class)
            ->assertSee('maximum of 5 stocks')
            ->assertDontSee('Add a stock')
            ->call('add', 'FFFF')
            ->assertSet('symbols', 'AAAA,BBBB,CCCC,DDDD,EEEE');
    }

    public function test_table_shows_formatted_values_and_na(): void
    {
        Stock::factory()->withRatios(['pe' => 24.5, 'dividend_yield' => 2.1, 'revenue_growth' => 8.5])->create([
            'ticker' => 'BBCA', 'sector' => 'Financials', 'price' => 9875, 'previous_close' => 9750,
            'market_cap' => 1_200_000_000_000_000,
        ]);
        Stock::factory()->withRatios(['pe' => null, 'dividend_yield' => 5.0, 'revenue_growth' => null])->create([
            'ticker' => 'BBRI', 'sector' => 'Financials', 'price' => 4500, 'previous_close' => 4500,
            'market_cap' => 600_000_000_000_000,
        ]);

        Livewire::withQueryParams(['symbols' => 'BBCA,BBRI'])
            ->test(Compare::class)
            ->assertSee('Rp 9,875')
            ->assertSee('Rp 4,500')
            ->assertSee('Rp 1,200.0T')
            ->assertSee('Rp 600.0T')
            ->assertSee('24.50')
            ->assertSee('N/A')
            ->assertSee('5.00%')
            ->assertSee('+8.50%')
            ->assertViewHas('best', fn ($best) => $best['dividend_yield'] === ['BBRI'] && $best['pe'] === []);
    }

    /** CMP-2 */
    public function test_cmp_2_best_pe_is_lowest_positive(): void
    {
        Stock::factory()->withRatios(['pe' => -3])->create(['ticker' => 'AAAA']);
        Stock::factory()->withRatios(['pe' => 12])->create(['ticker' => 'BBBB']);
        Stock::factory()->withRatios(['pe' => 20])->create(['ticker' => 'CCCC']);

        Livewire::withQueryParams(['symbols' => 'AAAA,BBBB,CCCC'])
            ->test(Compare::class)
            ->assertViewHas('best', fn ($best) => $best['pe'] === ['BBBB']);
    }
}
