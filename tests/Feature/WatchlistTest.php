<?php

namespace Tests\Feature;

use App\Livewire\Watchlist;
use App\Livewire\WatchlistButton;
use App\Models\CorporateEvent;
use App\Models\Stock;
use App\Models\StockRatio;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WatchlistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_watchlist_requires_auth(): void
    {
        $this->get('/watchlist')->assertRedirect('/login');
    }

    public function test_watchlist_shows_only_own_stocks(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $mine = Stock::factory()->create(['ticker' => 'BBCA']);
        $theirs = Stock::factory()->create(['ticker' => 'TLKM']);
        $user->watchlistStocks()->attach($mine);
        $other->watchlistStocks()->attach($theirs);

        $this->actingAs($user)->get('/watchlist')
            ->assertOk()->assertSee('BBCA')->assertDontSee('TLKM');
    }

    public function test_watchlist_shows_na_for_missing_values(): void
    {
        $user = User::factory()->create();
        $user->watchlistStocks()->attach(Stock::factory()->create([
            'ticker' => 'GOTO', 'pe_ratio' => null, 'pb_ratio' => null, 'dividend_yield' => null, 'as_of' => null,
        ]));

        $this->actingAs($user)->get('/watchlist')->assertSee('N/A');
    }

    /** WL-2 */
    public function test_wl_2_shows_price_change_as_of_ratios_and_the_next_event_date(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 17:00', 'Asia/Jakarta'));
        $user = User::factory()->create();
        $stock = Stock::factory()->create([
            'ticker' => 'BBCA', 'price' => 9875, 'previous_close' => 9750,
            'as_of' => CarbonImmutable::parse('2026-12-15 14:15', 'Asia/Jakarta')->utc(),
        ]);
        StockRatio::factory()->create(['stock_id' => $stock->id, 'pe' => 24.5, 'pbv' => 4.25, 'dividend_yield' => 2.1]);
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-10']);
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'date' => '2027-01-20']);
        CorporateEvent::factory()->create(['stock_id' => $stock->id, 'date' => '2026-12-18']);
        $user->watchlistStocks()->attach($stock);

        $this->actingAs($user)->get('/watchlist')
            ->assertSee('Rp 9,875')
            ->assertSee('+1.28%')
            ->assertSee('14:15 WIB')
            ->assertSee('24.50×')
            ->assertSee('4.25×')
            ->assertSee('2.10%')
            ->assertSeeHtml('data-next-event')
            ->assertSee('18 Dec 2026')
            ->assertDontSee('10 Dec 2026')
            ->assertDontSee('20 Jan 2027');
    }

    /** WL-2 */
    public function test_wl_2_falls_back_to_the_stock_columns_without_ratios_and_shows_a_dash_without_events(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create(['ticker' => 'TLKM', 'pe_ratio' => 12.34, 'pb_ratio' => 2.5, 'dividend_yield' => 4.2]);
        $user->watchlistStocks()->attach($stock);

        $this->actingAs($user)->get('/watchlist')
            ->assertSee('12.34×')
            ->assertSee('2.50×')
            ->assertSee('4.20%')
            ->assertSee('—');
    }

    /** WL-2 */
    public function test_wl_2_missing_ratios_show_na(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create(['pe_ratio' => null, 'pb_ratio' => null, 'dividend_yield' => null]);
        StockRatio::factory()->create(['stock_id' => $stock->id, 'pe' => null, 'pbv' => null, 'dividend_yield' => null]);
        $user->watchlistStocks()->attach($stock);

        Livewire::actingAs($user)->test(Watchlist::class)->assertSee('N/A');
    }

    public function test_empty_watchlist_links_to_screener(): void
    {
        $this->actingAs(User::factory()->create())->get('/watchlist')
            ->assertSee('Your Watchlist is empty')->assertSee(route('screener'), false);
    }

    public function test_user_can_remove_stock(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);
        $user->watchlistStocks()->attach($stock);

        Livewire::actingAs($user)->test(Watchlist::class)->call('remove', 'BBCA');

        $this->assertDatabaseMissing('watchlist_items', ['user_id' => $user->id, 'stock_id' => $stock->id]);
    }

    public function test_button_adds_and_removes_when_authenticated(): void
    {
        $user = User::factory()->create();
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);

        $component = Livewire::actingAs($user)->test(WatchlistButton::class, ['stock' => $stock])
            ->assertSee('Add to Watchlist')
            ->call('toggle')
            ->assertSee('Remove from Watchlist');
        $this->assertTrue($user->watchlistStocks()->whereKey($stock)->exists());

        $component->call('toggle')->assertSee('Add to Watchlist');
        $this->assertFalse($user->watchlistStocks()->whereKey($stock)->exists());
    }

    public function test_compact_button_renders(): void
    {
        $stock = Stock::factory()->create();

        Livewire::actingAs(User::factory()->create())->test(WatchlistButton::class, ['stock' => $stock, 'compact' => true])->assertSee('Add to Watchlist');
    }
}
