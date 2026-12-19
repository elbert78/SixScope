<?php

namespace Tests\Feature;

use App\Livewire\Markets;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockQuote;
use App\Models\StockRatio;
use App\Models\User;
use App\Support\HeatmapColour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MarketsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
    }

    private function stock(string $ticker, ?string $sector, ?float $marketCap, float $price, float $previousClose, int $volume = 1000, ?float $average = null): Stock
    {
        $stock = Stock::factory()->create(['ticker' => $ticker, 'sector' => $sector, 'market_cap' => $marketCap, 'price' => $price, 'previous_close' => $previousClose]);
        StockQuote::factory()->create(['stock_id' => $stock->id, 'price' => $price, 'previous_close' => $previousClose, 'volume' => $volume, 'value' => $price * $volume]);

        if ($average !== null) {
            StockRatio::factory()->create(['stock_id' => $stock->id, 'avg_volume_3m' => $average]);
        }

        return $stock;
    }

    public function test_guests_are_redirected(): void
    {
        $this->get('/markets')->assertRedirect('/login');
    }

    /** MKT-2, MKT-3, MKT-4 */
    public function test_it_renders_empty_states_without_data(): void
    {
        $this->actingAs($this->user)->get(route('markets'))
            ->assertOk()
            ->assertSee('data-empty-heatmap', false)
            ->assertSee('data-empty-sectors', false)
            ->assertDontSee('data-tile', false);
    }

    /** MKT-1 */
    public function test_it_shows_index_cards(): void
    {
        MarketIndex::factory()->create(['symbol' => '^JKSE', 'name' => 'IHSG', 'value' => 7000, 'previous_close' => 6900]);
        MarketIndex::factory()->create(['symbol' => '^JKLQ45', 'name' => 'LQ45', 'value' => 900, 'previous_close' => 910]);

        Livewire::actingAs($this->user)->test(Markets::class)
            ->assertSeeHtml('data-index="^JKSE"')->assertSeeHtml('data-index="^JKLQ45"')
            ->call('selectIndex', '^JKLQ45')->assertSet('chartSymbol', '^JKLQ45')
            ->call('selectIndex', '^NOPE')->assertSet('chartSymbol', '^JKLQ45');
    }

    /** MKT-2 */
    public function test_the_heatmap_has_a_tile_per_sized_stock_linking_to_the_stock_page(): void
    {
        $this->stock('BBCA', 'Financials', 900e12, 110, 100);
        $this->stock('BBRI', 'Financials', 600e12, 95, 100);
        $this->stock('TLKM', 'Telecom', 800e12, 100, 100);

        $this->actingAs($this->user)->get(route('markets'))
            ->assertOk()
            ->assertSeeHtml('data-tile="BBCA"')->assertSeeHtml('data-tile="BBRI"')->assertSeeHtml('data-tile="TLKM"')
            ->assertSee(route('stocks.show', ['stock' => 'BBCA']), false)
            ->assertSee('color-mix(in oklab, var(--color-positive)', false)
            ->assertSee('color-mix(in oklab, var(--color-negative)', false)
            ->assertDontSee('data-excluded-note', false);
    }

    /** MKT-2 */
    public function test_stocks_without_a_market_cap_are_left_off_the_map_and_counted(): void
    {
        $this->stock('BBCA', 'Financials', 900e12, 110, 100);
        $this->stock('NOCAP', 'Financials', null, 110, 100);
        $this->stock('NOCAP2', 'Mining', null, 90, 100);

        $this->actingAs($this->user)->get(route('markets'))
            ->assertSeeHtml('data-tile="BBCA"')
            ->assertDontSeeHtml('data-tile="NOCAP"')
            ->assertSeeHtml('data-excluded-note')
            ->assertSee('2 stocks without a market cap are not shown on the map.');
    }

    /** MKT-2 */
    public function test_a_null_sector_gets_a_localized_label(): void
    {
        $this->stock('BBCA', null, 900e12, 110, 100);
        $this->stock('TLKM', 'Telecom', 800e12, 100, 100);

        $this->actingAs($this->user)->get(route('markets'))->assertSee('No sector');

        $this->actingAs(User::factory()->create(['locale' => 'id']))->get(route('markets'))->assertSee('Tanpa sektor')->assertDontSee('No sector');
    }

    /** MKT-2 */
    public function test_tile_colour_follows_a_continuous_ramp_capped_at_45_percent(): void
    {
        $this->assertSame(15.0, HeatmapColour::strength(0.5));
        $this->assertSame(25.0, HeatmapColour::strength(-1.0));
        $this->assertSame(45.0, HeatmapColour::strength(3.0));
        $this->assertSame(45.0, HeatmapColour::strength(-8.0));
        $this->assertSame('background-color: var(--color-navy-600)', HeatmapColour::style(0.001));
        $this->assertStringContainsString('var(--color-positive) 15%', HeatmapColour::style(0.5));
    }

    /** MKT-2 */
    public function test_a_stock_without_a_change_gets_a_neutral_tile(): void
    {
        $stock = $this->stock('BBCA', 'Financials', 900e12, 110, 100);
        $stock->quote->update(['previous_close' => null]);

        $this->actingAs($this->user)->get(route('markets'))
            ->assertSeeHtml('data-tile="BBCA"')->assertSee('var(--color-navy-600)', false);
    }

    /** MKT-2 */
    public function test_heatmap_geometry_stays_inside_the_map(): void
    {
        $component = new Markets;
        $data = $component->buildHeatmap([
            ['sector' => 'A', 'market_cap' => 300.0, 'stocks' => [
                ['ticker' => 'AAAA', 'name' => 'A', 'market_cap' => 200.0, 'change_percent' => 1.0],
                ['ticker' => 'AAAB', 'name' => 'B', 'market_cap' => 100.0, 'change_percent' => -1.0],
                ['ticker' => 'AAAC', 'name' => 'C', 'market_cap' => null, 'change_percent' => 0.0],
            ]],
            ['sector' => null, 'market_cap' => 100.0, 'stocks' => [
                ['ticker' => 'ZZZZ', 'name' => 'Z', 'market_cap' => 100.0, 'change_percent' => null],
            ]],
        ]);

        $this->assertSame(1, $data['excluded']);
        $this->assertCount(2, $data['sectors']);

        foreach ($data['sectors'] as $sector) {
            $this->assertLessThanOrEqual(100.001, $sector['left'] + $sector['width']);
            $this->assertLessThanOrEqual(100.001, $sector['top'] + $sector['height']);

            foreach ($sector['tiles'] as $tile) {
                $this->assertLessThanOrEqual(100.001, $tile['left'] + $tile['width']);
                $this->assertLessThanOrEqual(100.001, $tile['top'] + $tile['height']);
            }
        }
    }

    /** MKT-3 */
    public function test_the_sector_table_lists_change_breadth_and_medians(): void
    {
        $this->stock('BBCA', 'Financials', 900e12, 110, 100);
        $this->stock('BBRI', 'Financials', 600e12, 95, 100);
        StockRatio::factory()->create(['stock_id' => Stock::where('ticker', 'BBCA')->value('id'), 'pe' => 20.0, 'pbv' => 4.0]);

        $this->actingAs($this->user)->get(route('markets'))
            ->assertSeeHtml('data-sector-row')->assertSee('Financials')->assertSee('20.00×')->assertSee('4.00×');
    }

    /** MKT-4 */
    public function test_most_active_and_volume_surge_link_to_stock_pages(): void
    {
        $this->stock('BBCA', 'Financials', 900e12, 110, 100, 5000, 1000);
        $this->stock('TLKM', 'Telecom', 800e12, 100, 100, 100, 1000);

        $this->actingAs($this->user)->get(route('markets'))
            ->assertSeeHtml('data-active-row')->assertSeeHtml('data-surge-row')
            ->assertSee('5.00×')
            ->assertSee(route('stocks.show', ['stock' => 'TLKM']), false);
    }
}
