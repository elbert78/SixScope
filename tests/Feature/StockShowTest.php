<?php

namespace Tests\Feature;

use App\Livewire\PriceChart;
use App\Livewire\StockShow;
use App\Models\Stock;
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

    /** STK-1 */
    public function test_stk_1_renders_header_and_indicators(): void
    {
        $stock = Stock::factory()->create([
            'ticker' => 'BBCA', 'name' => 'Bank Central Asia Tbk', 'sector' => 'Financials', 'price' => 9875,
            'previous_close' => 9750, 'market_cap' => 1_200_000_000_000_000, 'pe_ratio' => 24.5,
            'dividend_yield' => 2.1, 'revenue_growth' => 8.5, 'data_date' => '2026-06-30',
            'industry' => 'Banks - Regional', 'is_lq45' => true, 'as_of' => CarbonImmutable::parse('2026-06-30 14:15', 'Asia/Jakarta')->utc(),
        ]);

        $this->get(route('stocks.show', $stock))
            ->assertOk()
            ->assertSee('BBCA')
            ->assertSee('Bank Central Asia Tbk')
            ->assertSee('Financials')
            ->assertSee('Rp 9,875')
            ->assertSee('+Rp 125')
            ->assertSee('Banks - Regional')
            ->assertSeeHtml('data-badge="lq45"')
            ->assertDontSeeHtml('data-badge="inactive"')
            ->assertSee('As of 30 Jun 2026 14:15 WIB · delayed')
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

    /** STK-1 */
    public function test_stk_1_an_inactive_stock_still_renders_with_an_inactive_badge(): void
    {
        $stock = Stock::factory()->inactive()->create(['ticker' => 'GONE']);

        $this->get(route('stocks.show', $stock))->assertOk()->assertSee('GONE')->assertSeeHtml('data-badge="inactive"');
    }

    /** STK-1 */
    public function test_stk_1_header_has_the_watchlist_button_and_no_lq45_badge_for_other_stocks(): void
    {
        $stock = Stock::factory()->create(['is_lq45' => false]);

        $this->get(route('stocks.show', $stock))
            ->assertSee('Add to Watchlist')
            ->assertDontSeeHtml('data-badge="lq45"');
    }

    /** STK-2 */
    public function test_stk_2_the_overview_area_embeds_the_price_chart_component(): void
    {
        $stock = Stock::factory()->create();

        Livewire::test(StockShow::class, ['stock' => $stock])->assertSeeLivewire(PriceChart::class);
    }
}
