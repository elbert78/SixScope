<?php

namespace Tests\Feature;

use App\Enums\CorporateEventType;
use App\Livewire\Calendar;
use App\Models\CorporateEvent;
use App\Models\NewsItem;
use App\Models\Portfolio;
use App\Models\Stock;
use App\Models\TradingDay;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Stock $bbca;

    private Stock $tlkm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
        $this->user = User::factory()->create();
        $this->bbca = Stock::factory()->create(['ticker' => 'BBCA']);
        $this->tlkm = Stock::factory()->create(['ticker' => 'TLKM']);
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'type' => CorporateEventType::Dividend, 'date' => '2026-12-20', 'amount' => 125]);
        CorporateEvent::factory()->create(['stock_id' => $this->tlkm->id, 'type' => CorporateEventType::Earnings, 'date' => '2026-12-22', 'amount' => null]);
        Stock::query()->update(['created_at' => now()->subYear()]);
    }

    public function test_guests_are_redirected(): void
    {
        $this->get('/calendar')->assertRedirect('/login');
    }

    /** CAL-1 */
    public function test_it_lists_events_and_holidays_by_date(): void
    {
        TradingDay::factory()->create(['date' => '2026-12-25', 'is_trading_day' => false, 'reason' => 'Christmas Day']);

        $this->actingAs($this->user)->get(route('calendar'))
            ->assertOk()
            ->assertSee('BBCA')->assertSee('TLKM')->assertSee('Christmas Day')
            ->assertSee('20 Dec 2026')->assertSee('Rp 125.00 per share')
            ->assertSeeInOrder(['BBCA', 'TLKM', 'Christmas Day']);
    }

    /** CAL-1 */
    public function test_the_range_limits_how_far_ahead_it_looks(): void
    {
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'type' => CorporateEventType::Earnings, 'date' => '2027-02-10', 'amount' => null]);
        CorporateEvent::factory()->create(['stock_id' => $this->bbca->id, 'type' => CorporateEventType::Earnings, 'date' => '2026-12-30', 'amount' => null]);

        Livewire::actingAs($this->user)->test(Calendar::class)
            ->assertSet('days', 30)->assertDontSee('10 Feb 2027')->assertSee('30 Dec 2026')
            ->call('setDays', 90)->assertSet('days', 90)->assertSee('10 Feb 2027')
            ->call('setDays', 7)->assertSee('20 Dec 2026')->assertDontSee('30 Dec 2026')
            ->call('setDays', 5)->assertSet('days', 7);
    }

    /** CAL-1 */
    public function test_the_watchlist_scope_lists_only_watchlist_stocks(): void
    {
        $this->user->watchlistStocks()->attach($this->bbca);

        Livewire::actingAs($this->user)->test(Calendar::class)
            ->assertSee('TLKM')
            ->call('setScope', 'watchlist')->assertSet('scope', 'watchlist')
            ->assertSee('BBCA')->assertDontSee('TLKM');
    }

    /** CAL-1 */
    public function test_the_portfolio_scope_lists_only_stocks_with_an_open_holding(): void
    {
        $portfolio = Portfolio::factory()->create(['user_id' => $this->user->id]);
        Transaction::factory()->create(['portfolio_id' => $portfolio->id, 'stock_id' => $this->tlkm->id, 'lots' => 2, 'traded_on' => '2026-12-01']);
        $other = Portfolio::factory()->create();
        Transaction::factory()->create(['portfolio_id' => $other->id, 'stock_id' => $this->bbca->id, 'traded_on' => '2026-12-01']);

        Livewire::actingAs($this->user)->test(Calendar::class)
            ->call('setScope', 'portfolio')
            ->assertSee('TLKM')->assertDontSee('BBCA')
            ->call('setScope', 'nonsense')->assertSet('scope', 'portfolio');
    }

    /** CAL-1 */
    public function test_holidays_stay_in_every_scope(): void
    {
        TradingDay::factory()->create(['date' => '2026-12-25', 'is_trading_day' => false, 'reason' => 'Christmas Day']);

        Livewire::actingAs($this->user)->test(Calendar::class)->call('setScope', 'watchlist')->assertSee('Christmas Day');
    }

    /** CAL-2 */
    public function test_it_embeds_the_tradingview_economic_calendar_for_indonesia(): void
    {
        $this->actingAs($this->user)->get(route('calendar'))
            ->assertSee('wire:ignore', false)
            ->assertSee('embed-widget-events.js', false)
            ->assertSee('\\u0022countryFilter\\u0022:\\u0022id\\u0022', false)
            ->assertSee('\\u0022importanceFilter\\u0022:\\u0022-1,0,1\\u0022', false)
            ->assertSee('\\u0022colorTheme\\u0022:\\u0022dark\\u0022', false)
            ->assertSee('\\u0022locale\\u0022:\\u0022en\\u0022', false)
            ->assertSee('TradingView');

        $this->actingAs(User::factory()->create(['locale' => 'id']))->get(route('calendar'))
            ->assertSee('\\u0022locale\\u0022:\\u0022id\\u0022', false);
    }

    /** CAL-3 */
    public function test_listing_updates_show_new_stocks_and_listing_news(): void
    {
        $this->bbca->forceFill(['created_at' => now()->subDays(40)])->save();
        Stock::factory()->create(['ticker' => 'NEWC', 'created_at' => now()->subDay()]);
        NewsItem::factory()->listingEvent()->create(['headline' => 'NEWC lists on IDX today']);

        $this->actingAs($this->user)->get(route('calendar'))
            ->assertSeeHtml('data-new-listings')->assertSee('NEWC')->assertSee('NEWC lists on IDX today');
    }

    /** CAL-3 */
    public function test_new_listings_are_shown_in_batches(): void
    {
        $this->bbca->forceFill(['created_at' => now()->subDays(40)])->save();
        $this->tlkm->forceFill(['created_at' => now()->subDays(40)])->save();
        foreach (range(1, Calendar::LISTING_BATCH + 5) as $number) {
            Stock::factory()->create(['ticker' => sprintf('NW%02d', $number), 'created_at' => now()->subDay()]);
        }

        Livewire::actingAs($this->user)->test(Calendar::class)
            ->assertSee('NW20')->assertDontSee('NW21')->assertSeeHtml('data-more-listings')
            ->call('showMoreListings')
            ->assertSee('NW25')->assertDontSeeHtml('data-more-listings');
    }

    /** CAL-3 */
    public function test_listing_updates_show_empty_messages(): void
    {
        $this->actingAs($this->user)->get(route('calendar'))
            ->assertSeeHtml('data-empty-listings')->assertSeeHtml('data-empty-listing-news');
    }
}
