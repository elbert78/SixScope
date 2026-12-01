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

        Livewire::test(WatchlistButton::class, ['stock' => $stock, 'compact' => true])->assertSee('Add to Watchlist');
    }

    public function test_guest_flow_adds_pending_stock_after_login(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);

        Livewire::test(WatchlistButton::class, ['stock' => $stock])
            ->call('toggle')
            ->assertRedirect(route('login'));

        $this->assertSame('BBCA', session('watchlist.pending'));
        $this->assertSame(route('stocks.show', $stock), session('url.intended'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('stocks.show', $stock))
            ->assertSessionHas('status', 'BBCA added to your Watchlist');

        $this->assertTrue($user->watchlistStocks()->whereKey($stock)->exists());
        $this->assertNull(session('watchlist.pending'));
    }

    public function test_guest_flow_adds_pending_stock_after_register(): void
    {
        $stock = Stock::factory()->create(['ticker' => 'BBCA']);

        Livewire::test(WatchlistButton::class, ['stock' => $stock])->call('toggle');

        $this->post('/register', [
            'name' => 'Jane', 'email' => 'jane@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'jane@example.com')->firstOrFail();
        $this->assertTrue($user->watchlistStocks()->whereKey($stock)->exists());
    }
}
