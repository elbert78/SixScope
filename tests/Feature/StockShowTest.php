<?php

namespace Tests\Feature;

use App\Livewire\StockShow;
use App\Models\Stock;
use App\Models\StockPrice;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StockShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    /** Daily prices ending 2026-06-30, going back $days days. */
    private function seedHistory(Stock $stock, int $days): void
    {
        $end = CarbonImmutable::parse('2026-06-30');

        StockPrice::insert(collect(range(0, $days))->map(fn ($i) => [
            'stock_id' => $stock->id,
            'date' => $end->subDays($i)->toDateString(),
            'close' => 1000 + $i,
        ])->all());
    }

    public function test_renders_header_and_indicators(): void
    {
        $stock = Stock::factory()->create([
            'ticker' => 'BBCA', 'name' => 'Bank Central Asia Tbk', 'sector' => 'Financials', 'price' => 9875,
            'previous_close' => 9750, 'market_cap' => 1_200_000_000_000_000, 'pe_ratio' => 24.5,
            'dividend_yield' => 2.1, 'revenue_growth' => 8.5, 'data_date' => '2026-06-30',
        ]);

        $this->get(route('stocks.show', $stock))
            ->assertOk()
            ->assertSee('BBCA')
            ->assertSee('Bank Central Asia Tbk')
            ->assertSee('Financials')
            ->assertSee('Rp 9,875')
            ->assertSee('+Rp 125')
            ->assertSee('Data as of 30 Jun 2026')
            ->assertSee('Rp 1,200.0T')
            ->assertSee('24.50')
            ->assertSee('2.10%')
            ->assertSee('+8.50%')
            ->assertSee('Compare with')
            ->assertSee(route('compare', ['symbols' => 'BBCA']), false);
    }

    public function test_shows_na_for_missing_values_and_description_fallback(): void
    {
        $stock = Stock::factory()->create([
            'description' => null, 'pe_ratio' => null, 'dividend_yield' => null, 'revenue_growth' => null, 'market_cap' => null,
        ]);

        Livewire::test(StockShow::class, ['stock' => $stock])
            ->assertSee('No description available.')
            ->assertSee('N/A')
            ->assertSee('not available from the data provider');
    }

    public function test_unknown_ticker_is_404(): void
    {
        $this->get('/stocks/NOPE')->assertNotFound();
    }

    public function test_default_range_is_one_year_and_switching_changes_points(): void
    {
        $stock = Stock::factory()->create();
        $this->seedHistory($stock, 365 * 5 + 30);

        $count = fn ($c) => count($c['payload']['labels']);

        $component = Livewire::test(StockShow::class, ['stock' => $stock])
            ->assertViewHas('chart', fn ($c) => $c['active'] === '1Y' && $count($c) === 366);

        $component->call('setRange', '1M')
            ->assertViewHas('chart', fn ($c) => $c['active'] === '1M' && $count($c) === 32)
            ->assertDispatched('chart-data');

        $component->call('setRange', '5Y')
            ->assertViewHas('chart', fn ($c) => $c['active'] === '5Y' && $count($c) > 1800);
    }

    public function test_invalid_range_is_rejected(): void
    {
        $stock = Stock::factory()->create();
        $this->seedHistory($stock, 400);

        Livewire::test(StockShow::class, ['stock' => $stock])
            ->call('setRange', '10Y')
            ->assertSet('range', '1Y')
            ->assertNotDispatched('chart-data');
    }

    public function test_ranges_without_enough_history_are_disabled(): void
    {
        $stock = Stock::factory()->create();
        $this->seedHistory($stock, 120); // about 4 months

        Livewire::test(StockShow::class, ['stock' => $stock])
            ->assertViewHas('chart', fn ($c) => $c['availability'] === ['1M' => true, '3M' => true, '6M' => false, '1Y' => false, '5Y' => false]
                && $c['active'] === '3M');
    }

    public function test_short_history_tolerates_a_few_days(): void
    {
        $stock = Stock::factory()->create();
        $this->seedHistory($stock, 365 - 5); // starts 5 days after the 1Y start

        Livewire::test(StockShow::class, ['stock' => $stock])
            ->assertViewHas('chart', fn ($c) => $c['availability']['1Y'] === true && $c['availability']['5Y'] === false);
    }

    public function test_no_history_message(): void
    {
        $stock = Stock::factory()->create();

        Livewire::test(StockShow::class, ['stock' => $stock])
            ->assertSee('Historical price data is not available for this stock.')
            ->assertViewHas('chart', fn ($c) => $c['hasPrices'] === false);
    }
}
