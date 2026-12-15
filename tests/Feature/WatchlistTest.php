<?php

namespace Tests\Feature;

use App\Livewire\Watchlist;
use App\Livewire\WatchlistButton;
use App\Models\Stock;
use App\Models\User;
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
        $user->watchlistStocks()->attach(Stock::factory()->create(['ticker' => 'GOTO', 'market_cap' => null, 'data_date' => null]));

        $this->actingAs($user)->get('/watchlist')->assertSee('N/A');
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
