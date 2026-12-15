<?php

namespace Tests\Feature;

use App\Livewire\Home;
use App\Livewire\PriceChart;
use App\Models\IntradayPoint;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockQuote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 17:00:00', 'Asia/Jakarta'));
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function quoteFor(Stock $stock, float $value): void
    {
        StockQuote::factory()->create(['stock_id' => $stock->id, 'price' => $stock->price, 'previous_close' => $stock->previous_close, 'value' => $value]);
    }

    public function test_handles_empty_database(): void
    {
        Livewire::test(Home::class)->assertSee('Market data is currently unavailable');
        $this->get('/')->assertOk();
    }

    /** OV-1 */
    public function test_ov_1_shows_only_the_built_cards_and_no_hero_or_featured_stocks(): void
    {
        Stock::factory()->create(['price' => 110, 'previous_close' => 100]);

        $response = $this->get('/')->assertOk();

        $response->assertSeeHtml('data-card="breadth"')
            ->assertSeeHtml('data-card="movers"')
            ->assertSeeHtml('data-card="watchlist"')
            ->assertSeeHtml('data-card="upcoming"');

        foreach (['Featured Stocks', 'Market Overview', 'Heatmap', 'Portfolio', 'Latest news', 'Screen, compare and track'] as $retired) {
            $response->assertDontSee($retired);
        }
        $response->assertDontSeeHtml('data-card="heatmap"')->assertDontSeeHtml('data-card="news"');
    }

    /** OV-1 */
    public function test_ov_1_the_index_card_appears_with_ihsg_and_lq45_levels_and_a_chart(): void
    {
        MarketIndex::factory()->create(['symbol' => '^JKSE', 'name' => 'IHSG Composite', 'value' => 7000, 'previous_close' => 6900]);
        MarketIndex::factory()->create(['symbol' => '^JKLQ45', 'name' => 'LQ45 Index', 'value' => 900, 'previous_close' => 910]);
        MarketIndex::factory()->create(['symbol' => '^HIDE', 'name' => 'Hidden', 'value' => null, 'previous_close' => null]);

        $this->get('/')
            ->assertSeeHtml('data-card="index"')
            ->assertSee('IHSG Composite')
            ->assertSee('7,000.00')
            ->assertSee('+100.00')
            ->assertSee('LQ45 Index')
            ->assertSee('-1.10%')
            ->assertSeeHtml('data-price-chart')
            ->assertDontSee('Hidden');
    }

    /** OV-1 */
    public function test_ov_1_the_index_card_is_absent_without_index_data(): void
    {
        Stock::factory()->create();

        $this->get('/')->assertDontSeeHtml('data-card="index"');
    }

    /** OV-1 */
    public function test_ov_1_the_index_chart_uses_the_ihsg_series(): void
    {
        MarketIndex::factory()->create(['symbol' => '^JKLQ45', 'name' => 'LQ45 Index', 'value' => 900, 'previous_close' => 910]);
        $ihsg = MarketIndex::factory()->create(['symbol' => '^JKSE', 'name' => 'IHSG Composite', 'value' => 7000, 'previous_close' => 6900]);

        Livewire::test(Home::class)->assertViewHas('chartIndex', fn ($index) => $index->is($ihsg));
    }

    /** OV-1 */
    public function test_ov_1_breadth_counts_advancers_decliners_and_unchanged_among_active_stocks(): void
    {
        Stock::factory()->count(3)->create(['price' => 110, 'previous_close' => 100]);
        Stock::factory()->count(2)->create(['price' => 90, 'previous_close' => 100]);
        Stock::factory()->create(['price' => 100, 'previous_close' => 100]);
        Stock::factory()->create(['price' => null, 'previous_close' => null]);
        Stock::factory()->inactive()->create(['price' => 200, 'previous_close' => 100]);

        Livewire::test(Home::class)
            ->assertViewHas('breadth', ['advancers' => 3, 'decliners' => 2, 'unchanged' => 1, 'total' => 6])
            ->assertSeeHtml('data-breadth="advancers"');
    }

    /** OV-1 */
    public function test_ov_1_movers_list_top_five_gainers_losers_and_most_active_by_traded_value(): void
    {
        foreach (range(1, 7) as $i) {
            $stock = Stock::factory()->create(['ticker' => 'UP'.chr(64 + $i), 'price' => 1000 + $i * 10, 'previous_close' => 1000]);
            $this->quoteFor($stock, $i * 1_000_000_000);
        }
        $down = Stock::factory()->create(['ticker' => 'DOWN', 'price' => 900, 'previous_close' => 1000]);
        $this->quoteFor($down, 50_000_000_000);
        Stock::factory()->create(['ticker' => 'NONE', 'price' => null, 'previous_close' => null]);

        Livewire::test(Home::class)
            ->assertViewHas('movers', function (array $movers) {
                return $movers['gainers']->count() === 5 && $movers['gainers']->first()->ticker === 'UPG'
                    && $movers['losers']->pluck('ticker')->all() === ['DOWN']
                    && $movers['active']->pluck('ticker')->all() === ['DOWN', 'UPG', 'UPF', 'UPE', 'UPD'];
            });
    }

    /** OV-1, DATA-11 */
    public function test_ov_1_movers_link_to_stock_pages_and_show_traded_value(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA', 'price' => 110, 'previous_close' => 100]);
        $this->quoteFor($stock, 2_500_000_000_000);

        $this->get('/')
            ->assertSee(route('stocks.show', $stock), false)
            ->assertSee('Value Rp 2.5T');
    }

    /** OV-1 */
    public function test_ov_1_inactive_stocks_never_appear_in_movers_or_breadth(): void
    {
        $gone = Stock::factory()->inactive()->create(['ticker' => 'GONE', 'price' => 500, 'previous_close' => 100]);
        $this->quoteFor($gone, 99_000_000_000_000);
        Stock::factory()->create(['ticker' => 'LIVE', 'price' => 101, 'previous_close' => 100]);

        Livewire::test(Home::class)
            ->assertDontSee('GONE')
            ->assertViewHas('breadth', fn ($b) => $b['total'] === 1)
            ->assertViewHas('movers', fn ($m) => $m['gainers']->pluck('ticker')->all() === ['LIVE'] && $m['active']->isEmpty());
    }

    /** OV-1 */
    public function test_ov_1_the_watchlist_card_shows_up_to_eight_of_the_users_stocks(): void
    {
        foreach (range(1, 10) as $i) {
            $this->user->watchlistStocks()->attach(Stock::factory()->create(['ticker' => 'WL'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'price' => 1000, 'previous_close' => 990]));
        }
        $other = User::factory()->create();
        $other->watchlistStocks()->attach(Stock::factory()->create(['ticker' => 'OTHR', 'price' => null, 'previous_close' => null]));

        Livewire::test(Home::class)
            ->assertViewHas('watchlist', fn ($w) => $w->count() === 8 && $w->first()->ticker === 'WL01')
            ->assertDontSee('OTHR');
    }

    /** OV-1 */
    public function test_ov_1_an_empty_watchlist_card_links_to_the_screener(): void
    {
        $this->get('/')
            ->assertSee('Your Watchlist is empty.')
            ->assertSee(route('screener'), false);
    }

    /** OV-2 */
    public function test_ov_2_the_watchlist_card_links_to_the_watchlist_and_index_has_no_link_until_markets_exists(): void
    {
        MarketIndex::factory()->create(['symbol' => '^JKSE', 'value' => 7000, 'previous_close' => 6900]);

        $html = $this->get('/')->assertSee(route('watchlist'), false)->getContent();

        $this->assertStringNotContainsString('/markets', $html);
    }

    /** DATA-11 */
    public function test_data_11_prices_carry_an_as_of_time_and_the_page_never_says_live(): void
    {
        $stock = Stock::factory()->create(['price' => 110, 'previous_close' => 100, 'as_of' => CarbonImmutable::parse('2026-12-15 14:15', 'Asia/Jakarta')->utc()]);
        $this->quoteFor($stock, 1_000_000);
        $this->user->watchlistStocks()->attach($stock);
        MarketIndex::factory()->create(['symbol' => '^JKSE', 'value' => 7000, 'previous_close' => 6900, 'as_of' => CarbonImmutable::parse('2026-12-15 14:15', 'Asia/Jakarta')->utc()]);

        $html = $this->get('/')->assertSee('As of 14:15 WIB · delayed')->getContent();

        $this->assertStringNotContainsStringIgnoringCase('real-time', $html);
        $this->assertStringNotContainsStringIgnoringCase('realtime', $html);
        $this->assertDoesNotMatchRegularExpression('/\blive\b/i', strip_tags($html));
    }

    /** CHART-1 */
    public function test_chart_1_the_index_chart_default_is_1d_in_a_session(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:30:00', 'Asia/Jakarta'));
        $index = MarketIndex::factory()->create(['symbol' => '^JKSE', 'value' => 7000, 'previous_close' => 6900]);
        IntradayPoint::create(['market_index_id' => $index->id, 'price' => 6950, 'volume' => 1, 'as_of' => CarbonImmutable::parse('2026-12-15 09:00', 'Asia/Jakarta')->utc()]);

        Livewire::test(PriceChart::class, ['subject' => $index])->assertSet('range', '1D');
    }
}
