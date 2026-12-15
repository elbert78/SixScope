<?php

namespace Tests\Feature;

use App\Livewire\Home;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_handles_empty_database(): void
    {
        Livewire::test(Home::class)->assertSee('Market data is currently unavailable');
        $this->withoutVite()->actingAs(User::factory()->create())->get('/')->assertOk();
    }

    public function test_shows_indices_gainers_losers_and_featured(): void
    {
        MarketIndex::factory()->create(['symbol' => '^JKSE', 'name' => 'IHSG Composite', 'value' => 7000, 'previous_close' => 6900]);
        MarketIndex::factory()->create(['symbol' => '^JKLQ45', 'name' => 'LQ45 Index', 'value' => null, 'previous_close' => null]);

        foreach (range(1, 7) as $i) {
            Stock::factory()->create([
                'ticker' => 'UP'.chr(64 + $i), 'price' => 1000 + $i * 10, 'previous_close' => 1000,
                'market_cap' => $i * 1_000_000_000_000,
            ]);
        }
        Stock::factory()->create(['ticker' => 'DOWN', 'market_cap' => 1, 'price' => 900, 'previous_close' => 1000]);
        Stock::factory()->create(['ticker' => 'NULL', 'price' => null, 'previous_close' => null, 'market_cap' => null]);

        Livewire::test(Home::class)
            ->assertSee('IHSG Composite')
            ->assertDontSee('LQ45 Index')
            ->assertViewHas('gainers', fn ($g) => $g->count() === 5 && $g->first()->ticker === 'UPG')
            ->assertViewHas('losers', fn ($l) => $l->pluck('ticker')->all() === ['DOWN'])
            ->assertViewHas('featured', fn ($f) => $f->count() === 6 && $f->first()->ticker === 'UPG')
            ->assertSee('Data as of');
    }
}
